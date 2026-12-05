<?php
/**
 * Clase de conexión (Singleton) sobre PDO. Toda consulta usa sentencias
 * preparadas (OWASP A03: Inyección).
 */
final class Database
{
    private static ?Database $instancia = null;
    private PDO $pdo;

    private function __construct()
    {
        $c   = Config::obtener('db');
        $dsn = "mysql:host={$c['host']};dbname={$c['nombre']};charset={$c['charset']}";
        try {
            $this->pdo = new PDO($dsn, $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // No exponer credenciales ni el DSN al usuario.
            throw new RuntimeException('No fue posible conectar con la base de datos.', 0, $e);
        }
    }

    public static function obtener(): Database
    {
        return self::$instancia ??= new Database();
    }

    /** Solo para pruebas: inyecta un PDO ya creado. */
    public static function inyectar(PDO $pdo): void
    {
        $db = (new ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $ref = new ReflectionProperty(self::class, 'pdo');
        $ref->setValue($db, $pdo);
        self::$instancia = $db;
    }

    public function consultar(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function fila(string $sql, array $params = []): ?array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $f = $st->fetch();
        return $f === false ? null : $f;
    }

    public function valor(string $sql, array $params = []): mixed
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    public function ejecutar(string $sql, array $params = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function iniciarTransaccion(): void { $this->pdo->beginTransaction(); }
    public function confirmar(): void          { $this->pdo->commit(); }
    public function revertir(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}
