<?php

namespace App\Tests\Integration;

use App\Entity\Aula;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AulaRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'aula');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $nombreAula = 'Aula de prueba '.$this->sufijoUnico();

        // 1. Crear y persistir la entidad (capacidad_maxima es NOT NULL)
        $this->aula = (new Aula())
            ->setAulaNombre($nombreAula)
            ->setCapacidadMaxima(15);

        $this->entityManager->persist($this->aula);
        $this->entityManager->flush();

        // 2. Validar persistencia y consultas de Doctrine ORM
        $repository = $this->entityManager->getRepository(Aula::class);
        $result = $repository->findOneBy(['aulaNombre' => $nombreAula]);

        // 3. Aserciones de integridad
        self::assertNotNull($result);
        self::assertSame($nombreAula, $result->getAulaNombre());
        self::assertSame(15, $result->getCapacidadMaxima());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            $this->limpiarEntidades($this->entityManager, [$this->aula]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
