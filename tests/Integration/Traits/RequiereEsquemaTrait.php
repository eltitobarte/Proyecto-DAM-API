<?php

namespace App\Tests\Integration\Traits;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Permite omitir los tests de integración cuando la base de datos de test no está
 * migrada, en lugar de fallar con errores confusos por tablas o columnas ausentes.
 */
trait RequiereEsquemaTrait
{
    protected function exigirTabla(EntityManagerInterface $entityManager, string $tabla): void
    {
        $tablas = array_map(
            static fn (string $nombre): string => mb_strtolower($nombre),
            $entityManager->getConnection()->createSchemaManager()->listTableNames()
        );

        if (!\in_array($tabla, $tablas, true)) {
            self::markTestSkipped(sprintf(
                'La tabla "%s" no existe en la base de datos de test. Ejecuta "php bin/console doctrine:migrations:migrate --env=test".',
                $tabla
            ));
        }
    }

    protected function exigirColumna(EntityManagerInterface $entityManager, string $tabla, string $columna): void
    {
        $columnas = array_change_key_case(
            $entityManager->getConnection()->createSchemaManager()->listTableColumns($tabla),
            \CASE_LOWER
        );

        if (!array_key_exists($columna, $columnas)) {
            self::markTestSkipped(sprintf(
                'La columna "%s.%s" no existe en la base de datos de test: el esquema está desincronizado.',
                $tabla,
                $columna
            ));
        }
    }

    /**
     * Elimina las entidades creadas por un test para no dejar residuos en la base
     * de datos de test, que es compartida por toda la suite de integración.
     *
     * @param array<int, object|null> $entidades
     */
    protected function limpiarEntidades(EntityManagerInterface $entityManager, array $entidades): void
    {
        try {
            $hayQueEliminar = false;

            foreach ($entidades as $entidad) {
                if (null !== $entidad && $entityManager->contains($entidad)) {
                    $entityManager->remove($entidad);
                    $hayQueEliminar = true;
                }
            }

            if ($hayQueEliminar) {
                $entityManager->flush();
            }
        } catch (\Throwable) {
            // La limpieza de datos nunca debe enmascarar el resultado real del test.
        }
    }

    /**
     * Genera un sufijo único para nombres y correos, evitando choques con los
     * índices únicos cuando se repiten ejecuciones de la suite.
     */
    protected function sufijoUnico(): string
    {
        return bin2hex(random_bytes(6));
    }
}
