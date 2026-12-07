<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Administrador;
use App\Entity\Profesor;
use PHPUnit\Framework\TestCase;

final class UsuariosIdTest extends TestCase
{
    public function testLosNuevosUsuariosRecibenIdsNoConsecutivos(): void
    {
        $ids = [];

        for ($i = 0; $i < 25; ++$i) {
            $usuario = $i % 2 === 0 ? new Administrador() : new Profesor();
            $id = $usuario->getId();

            self::assertNotNull($id);
            self::assertGreaterThanOrEqual(1_000_000_000, $id);
            self::assertLessThanOrEqual(2_147_483_000, $id);

            $ids[] = $id;
        }

        // Ningún id se repite.
        self::assertCount(\count($ids), array_unique($ids));

        // Ningún par de ids generados es consecutivo (diferencia mayor que 1).
        sort($ids);

        for ($i = 1, $total = \count($ids); $i < $total; ++$i) {
            self::assertGreaterThan(1, $ids[$i] - $ids[$i - 1]);
        }
    }
}
