<?php

namespace App\Tests\Unit\Entity;

use App\Entity\RegistroDiario;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RegistroDiarioValidationTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testElAnimoPorDefectoEsContentoYNoGeneraErrores(): void
    {
        $registro = new RegistroDiario();

        self::assertSame(RegistroDiario::ANIMO_CONTENTO, $registro->getAnimo());
        self::assertCount(0, $this->validator->validate($registro));
    }

    public function testTodosLosAnimosDeclaradosSonValidos(): void
    {
        foreach (RegistroDiario::ANIMOS as $animo) {
            $registro = (new RegistroDiario())->setAnimo($animo);

            self::assertCount(0, $this->validator->validate($registro));
        }
    }

    public function testElAnimoDebeSerValido(): void
    {
        $registro = (new RegistroDiario())->setAnimo('enfadado');

        self::assertContains('animo', $this->propiedades($this->validator->validate($registro)));
    }

    public function testElAnimoNoPuedeEstarVacio(): void
    {
        $registro = (new RegistroDiario())->setAnimo('');

        self::assertContains('animo', $this->propiedades($this->validator->validate($registro)));
    }

    public function testElAnimoNoPuedeSerNulo(): void
    {
        $registro = (new RegistroDiario())->setAnimo(null);

        self::assertContains('animo', $this->propiedades($this->validator->validate($registro)));
    }

    public function testLaSiestaAceptaTextoLibreYEsOpcional(): void
    {
        $conTexto = (new RegistroDiario())->setSiesta('Durmió 90 minutos después de comer.');
        self::assertSame('Durmió 90 minutos después de comer.', $conTexto->getSiesta());
        self::assertCount(0, $this->validator->validate($conTexto));

        $sinTexto = (new RegistroDiario())->setSiesta(null);
        self::assertNull($sinTexto->getSiesta());
        self::assertCount(0, $this->validator->validate($sinTexto));
    }

    /**
     * @return string[]
     */
    private function propiedades(ConstraintViolationListInterface $violaciones): array
    {
        $propiedades = [];

        foreach ($violaciones as $violacion) {
            $propiedades[] = $violacion->getPropertyPath();
        }

        return $propiedades;
    }
}
