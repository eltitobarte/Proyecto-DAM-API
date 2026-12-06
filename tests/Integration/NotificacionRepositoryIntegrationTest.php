<?php

namespace App\Tests\Integration;

use App\Entity\Notificacion;
use App\Repository\NotificacionRepository;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class NotificacionRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
    }

    public function testElPanelDeUnUsuarioSinNotificacionesEstaVacio(): void
    {
        $notificaciones = $this->repositorio();

        self::assertSame(0, $notificaciones->countPanelByUsuario(999001));
        self::assertSame([], $notificaciones->findPanelByUsuario(999001));
        self::assertSame([], $notificaciones->findNoLeidas(999001));
        self::assertSame(0, $notificaciones->countNoLeidas(999001));
    }

    public function testElResumenPorTipoEstaVacioSinNotificaciones(): void
    {
        $notificaciones = $this->repositorio();

        self::assertSame([], $notificaciones->contarPorTipo(999001));
        self::assertSame([], $notificaciones->contarNoLeidasPorTipo(999001));
    }

    public function testNoSeActualizaNingunaNotificacionInexistente(): void
    {
        self::assertSame(0, $this->repositorio()->marcarComoLeidas(999001));
    }

    public function testLosTiposDeclaradosEnLaEntidadSonValidos(): void
    {
        self::assertContains(Notificacion::TIPO_CHAT, Notificacion::TIPOS);
        self::assertContains(Notificacion::TIPO_MENU, Notificacion::TIPOS);
        self::assertContains(Notificacion::TIPO_EVENTO, Notificacion::TIPOS);
        self::assertContains(Notificacion::TIPO_REGISTRO, Notificacion::TIPOS);
        self::assertContains(Notificacion::TIPO_SISTEMA, Notificacion::TIPOS);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager = null;
    }

    private function repositorio(): NotificacionRepository
    {
        self::assertNotNull($this->entityManager);
        $this->exigirTabla($this->entityManager, 'notificacion');
        $this->exigirColumna($this->entityManager, 'notificacion', 'destinatario_id');

        /** @var NotificacionRepository $repositorio */
        $repositorio = $this->entityManager->getRepository(Notificacion::class);

        return $repositorio;
    }
}
