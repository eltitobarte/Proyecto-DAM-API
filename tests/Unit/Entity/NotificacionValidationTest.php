<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Notificacion;
use App\Entity\TutorLegal;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class NotificacionValidationTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testNotificacionValidaNoGeneraErrores(): void
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($this->destinatario())
            ->setTipo(Notificacion::TIPO_CHAT)
            ->setTitulo('Nuevo mensaje de la tutora')
            ->setMensaje('Tienes un mensaje nuevo en el chat.')
            ->setReferencia('chat:12');

        self::assertCount(0, $this->validator->validate($notificacion));
        self::assertFalse($notificacion->isLeida());
        self::assertInstanceOf(\DateTimeImmutable::class, $notificacion->getFechaCreacion());
    }

    public function testElDestinatarioEsObligatorio(): void
    {
        $notificacion = (new Notificacion())
            ->setTipo(Notificacion::TIPO_SISTEMA)
            ->setTitulo('Aviso del centro')
            ->setMensaje('Se ha publicado el menú de la semana.');

        self::assertContains('destinatario', $this->propiedades($this->validator->validate($notificacion)));
    }

    public function testElTipoDebeSerValido(): void
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($this->destinatario())
            ->setTipo('tipo-inventado')
            ->setTitulo('Aviso')
            ->setMensaje('Mensaje de prueba');

        self::assertContains('tipo', $this->propiedades($this->validator->validate($notificacion)));
    }

    public function testElTituloYElMensajeSonObligatorios(): void
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($this->destinatario())
            ->setTipo(Notificacion::TIPO_MENU)
            ->setTitulo('   ')
            ->setMensaje('');

        $propiedades = $this->propiedades($this->validator->validate($notificacion));

        self::assertContains('titulo', $propiedades);
        self::assertContains('mensaje', $propiedades);
    }

    public function testElMensajeNoPuedeSuperarLosDosMilCaracteres(): void
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($this->destinatario())
            ->setTipo(Notificacion::TIPO_REGISTRO)
            ->setTitulo('Registro diario')
            ->setMensaje(str_repeat('a', 2001));

        self::assertContains('mensaje', $this->propiedades($this->validator->validate($notificacion)));
    }

    public function testLaReferenciaNoPuedeSuperarLosCienCaracteres(): void
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($this->destinatario())
            ->setTipo(Notificacion::TIPO_EVENTO)
            ->setTitulo('Nuevo evento')
            ->setMensaje('Se ha creado un evento nuevo.')
            ->setReferencia(str_repeat('x', 101));

        self::assertContains('referencia', $this->propiedades($this->validator->validate($notificacion)));
    }

    public function testTodosLosTiposDeclaradosSonValidos(): void
    {
        foreach (Notificacion::TIPOS as $tipo) {
            $notificacion = (new Notificacion())
                ->setDestinatario($this->destinatario())
                ->setTipo($tipo)
                ->setTitulo('Aviso')
                ->setMensaje('Mensaje de prueba');

            self::assertCount(0, $this->validator->validate($notificacion));
        }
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

    private function destinatario(): TutorLegal
    {
        return (new TutorLegal())
            ->setNombre('María')
            ->setApellidos('López Pérez')
            ->setCorreoElectronico('maria.lopez@guarderia.test');
    }
}
