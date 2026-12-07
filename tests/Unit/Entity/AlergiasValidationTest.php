<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Alergias;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AlergiasValidationTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testElValorPorDefectoEsAlergiaYNoGeneraErrores(): void
    {
        $alergia = new Alergias();

        self::assertSame(Alergias::TIPO_ALERGIA, $alergia->getTipo());
        self::assertCount(0, $this->validator->validate($alergia));
    }

    public function testTodosLosTiposDeclaradosSonValidos(): void
    {
        foreach (Alergias::TIPOS as $tipo) {
            $alergia = (new Alergias())->setTipo($tipo);

            self::assertCount(0, $this->validator->validate($alergia));
        }
    }

    public function testElTipoDebeSerValido(): void
    {
        $alergia = (new Alergias())->setTipo('tipo-inventado');

        self::assertContains('tipo', $this->propiedades($this->validator->validate($alergia)));
    }

    public function testElTipoNoPuedeEstarVacio(): void
    {
        $alergia = (new Alergias())->setTipo('');

        self::assertContains('tipo', $this->propiedades($this->validator->validate($alergia)));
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
