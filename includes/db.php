<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function db_statement(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement;
}

function db_fetch(string $sql, array $params = []): ?array
{
    $row = db_statement($sql, $params)->fetch();

    return $row === false ? null : $row;
}

function db_fetch_all(string $sql, array $params = []): array
{
    return db_statement($sql, $params)->fetchAll();
}

function db_execute(string $sql, array $params = []): int
{
    return db_statement($sql, $params)->rowCount();
}

function db_insert_id(): int
{
    return (int) db()->lastInsertId();
}

function db_transaction(callable $callback): mixed
{
    $pdo = db();
    $invoke = static function () use ($callback, $pdo): mixed {
        $reflection = new ReflectionFunction(Closure::fromCallable($callback));

        return $reflection->getNumberOfParameters() > 0 ? $callback($pdo) : $callback();
    };

    if ($pdo->inTransaction()) {
        return $invoke();
    }

    $pdo->beginTransaction();

    try {
        $result = $invoke();
        $pdo->commit();

        return $result;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}
