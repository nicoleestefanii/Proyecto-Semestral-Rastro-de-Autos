<?php
/**
 * Contrato (interfaz) único para las operaciones criptográficas.
 * El hashing de contraseñas y la firma digital de registros lo implementan
 * por igual, de modo que la lógica de negocio depende de la abstracción y no
 * de un algoritmo concreto (SOLID: Inversión de dependencias / Abierto-Cerrado).
 */
interface ServicioCriptografico
{
    /**
     * Transforma los datos: hash de una contraseña o firma de un registro.
     * @param array $contexto Parámetros del algoritmo (p. ej. llave_privada).
     */
    public function transformar(string $datos, array $contexto = []): string;

    /** Comprueba que $resultado corresponde a $datos. */
    public function verificar(string $datos, string $resultado, array $contexto = []): bool;

    /** Nombre del algoritmo, se guarda junto a la firma para poder auditarla. */
    public function algoritmo(): string;
}
