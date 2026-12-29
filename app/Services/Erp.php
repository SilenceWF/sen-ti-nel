<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * The company's ERP database, read only. The one query that lists a day's orders lives in a YAML
 * file on the server, the day is always bound as :from and :to, and the database account should be
 * allowed to read and nothing else. Nothing is ever written there.
 */
class Erp
{
    /** Words that can never appear in the lookup query (defence in depth: the account is read-only anyway). */
    private const FORBIDDEN = 'insert|update|delete|drop|alter|create|truncate|merge|exec|execute|grant|revoke|call|into|xp_\w+|sp_\w+';

    /** Is there a connection to try (host, user and so on)? Does not need the mapping file. */
    public function configured(): bool
    {
        return config('erp.driver') === 'sqlite' ? filled(config('erp.database')) : filled(config('erp.host')) && filled(config('erp.username'));
    }

    public function enabled(): bool
    {
        return config('erp.enabled') && filled(config('erp.host') ?: config('erp.database')) && is_file((string) config('erp.mapping_file'));
    }

    /** The day query from the YAML file, checked. */
    public function ordersQuery(): string
    {
        try {
            $yaml = (array) Yaml::parse(File::get((string) config('erp.mapping_file')));
        } catch (Throwable $e) {
            throw new RuntimeException('ERP query file cannot be read: '.$e->getMessage());
        }
        $query = trim((string) ($yaml['orders'] ?? ''));
        if ($problem = $this->queryProblem($query)) {
            throw new RuntimeException('ERP query is not allowed: '.$problem);
        }

        return rtrim($query, ';');
    }

    /** Why a query may not be used, or null. */
    public function queryProblem(string $query): ?string
    {
        $q = rtrim(trim($query), ';');
        if (! preg_match('/^(select|with)\b/i', $q)) {
            return 'it must start with SELECT (or WITH).';
        }
        if (str_contains($q, ';')) {
            return 'only one statement is allowed.';
        }
        if (! preg_match('/:from\b/', $q) || ! preg_match('/:to\b/', $q)) {
            return 'it must filter the day with :from and :to.';
        }
        if (preg_match('/--|\/\*/', $q)) {
            return 'comments are not allowed.';
        }
        if (preg_match('/\b('.self::FORBIDDEN.')\b/i', $q, $m)) {
            return 'the word "'.$m[1].'" is not allowed.';
        }

        return null;
    }

    /**
     * Run one read query on the ERP connection and return the rows as arrays. Callers pass fixed SQL
     * with bound values only. $detail puts the database's own error message in the exception (for the
     * console commands); the web never gets it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $bindings = [], bool $detail = false): array
    {
        try {
            if (config('erp.driver') === 'dblib') {
                $st = $this->pdo()->prepare($sql);
                $st->execute($bindings);
                $rows = $st->fetchAll(PDO::FETCH_ASSOC);
                // FreeTDS can stop half way (a timeout, a bad value) without throwing.
                if (! in_array($st->errorCode(), [null, '00000'], true)) {
                    throw new RuntimeException('The answer was cut short: '.implode(' ', $st->errorInfo()));
                }

                return $rows;
            }
            $name = 'erp';
            config(['database.connections.'.$name => $this->connection()]);
            DB::purge($name);
            try {
                return array_map(fn ($r) => (array) $r, DB::connection($name)->select($sql, $bindings));
            } finally {
                DB::purge($name);
            }
        } catch (Throwable $e) {
            // The message may contain the host or the query: keep it in the log, not in the answer.
            report($e);
            throw new RuntimeException($detail ? $e->getMessage() : 'The ERP could not be read.');
        }
    }

    /** SQL Server through FreeTDS (pdo_dblib): no Microsoft driver needed on Linux. */
    private function pdo(): PDO
    {
        $c = config('erp');
        $dsn = 'dblib:host='.$c['host'].($c['port'] ? ':'.$c['port'] : '').($c['database'] ? ';dbname='.$c['database'] : '').';charset='.($c['encoding'] ?: 'UTF-8');

        return new PDO($dsn, (string) $c['username'], (string) $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => (int) $c['timeout'],
        ]);
    }

    /** A table or column name that is safe to put in a query (letters, digits, underscore). */
    public static function identifier(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $name);
    }

    private function connection(): array
    {
        $driver = (string) config('erp.driver');
        $c = config('erp');
        $base = ['driver' => $driver, 'database' => $c['database'], 'prefix' => '', 'foreign_key_constraints' => false];
        if ($driver === 'sqlite') {
            return $base;
        }

        return $base + [
            'host' => $c['host'], 'port' => $c['port'] ?: null, 'username' => $c['username'], 'password' => $c['password'],
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'schema' => 'public',
            'options' => $driver === 'sqlsrv' ? [] : [PDO::ATTR_TIMEOUT => (int) $c['timeout']],
            'trust_server_certificate' => true, 'encrypt' => 'yes', 'login_timeout' => (int) $c['timeout'],
        ];
    }

    /**
     * Start and end of a day, bound to :from and :to. SQL Server reads "2027-01-15" as year-day-month
     * under a Greek login, so it gets the one form it never misreads.
     *
     * @return array{from: string, to: string}
     */
    public function dayBounds(Carbon $day): array
    {
        $date = $day->format(in_array(config('erp.driver'), ['dblib', 'sqlsrv'], true) ? 'Ymd' : 'Y-m-d');

        return ['from' => $date.' 00:00:00', 'to' => $date.' 23:59:59'];
    }

    /** Text as the ERP stores it, made UTF-8 (Greek code page if need be). */
    public function clean(mixed $value): string
    {
        $value = (string) $value;
        if ($enc = config('erp.encoding')) {
            $value = mb_convert_encoding($value, 'UTF-8', (string) $enc);
        } elseif (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1253');
        }

        return mb_substr(trim(preg_replace('/\s+/u', ' ', $value) ?? ''), 0, 255);
    }
}
