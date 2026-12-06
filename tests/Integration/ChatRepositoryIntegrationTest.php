<?php

namespace App\Tests\Integration;

use App\Entity\Chat;
use App\Repository\ChatRepository;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ChatRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
    }

    public function testLaConversacionEntreDosUsuariosSinMensajesEstaVacia(): void
    {
        $chats = $this->repositorio();

        self::assertSame([], $chats->findConversacionEntre(999001, 999002));
        self::assertNull($chats->findUltimoMensajeEntre(999001, 999002));
        self::assertSame([], $chats->findConversacionEntre(999001, 999002, new \DateTimeImmutable('-7 days'), 50));
    }

    public function testNoHayInterlocutoresNiMensajesPendientes(): void
    {
        $chats = $this->repositorio();

        self::assertSame([], $chats->findInterlocutorIds(999001));
        self::assertSame([], $chats->findNoLeidosEntre(999001, 999002));
        self::assertSame(0, $chats->countNoLeidosEntre(999001, 999002));
        self::assertSame(0, $chats->marcarComoLeidos(999001, 999002));
    }

    public function testElMensajeNaceSinLeer(): void
    {
        $chat = (new Chat())->setMensaje('Mensaje de prueba');

        self::assertFalse($chat->isLeida());
        self::assertTrue($chat->setLeida(true)->isLeida());
        self::assertInstanceOf(\DateTimeImmutable::class, $chat->getFechaEnvio());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager = null;
    }

    private function repositorio(): ChatRepository
    {
        self::assertNotNull($this->entityManager);
        $this->exigirTabla($this->entityManager, 'chat');
        $this->exigirColumna($this->entityManager, 'chat', 'remitente_id');
        $this->exigirColumna($this->entityManager, 'chat', 'destinatario_id');
        $this->exigirColumna($this->entityManager, 'chat', 'leida');

        /** @var ChatRepository $repositorio */
        $repositorio = $this->entityManager->getRepository(Chat::class);

        return $repositorio;
    }
}
