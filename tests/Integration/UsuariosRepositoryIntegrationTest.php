<?php

namespace App\Tests\Integration;

use App\Entity\Aula;
use App\Entity\Profesor;
use App\Entity\Usuarios;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class UsuariosRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;
    private ?Profesor $profesor = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'usuarios');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $sufijo = $this->sufijoUnico();
        $correo = 'profesor.'.$sufijo.'@guarderia.test';

        // Usuarios es una entidad abstracta con herencia JOINED: se persiste a
        // través de una de sus subclases (el rol lo asigna el DiscriminatorMap).
        $this->aula = (new Aula())
            ->setAulaNombre('Aula profesor '.$sufijo)
            ->setCapacidadMaxima(12);

        $this->profesor = (new Profesor())
            ->setNombre('Luis')
            ->setApellidos('Martín Ruiz')
            ->setCorreoElectronico($correo)
            ->setContrasenya('contrasenya-de-prueba')
            ->setImparte($this->aula);

        $this->entityManager->persist($this->aula);
        $this->entityManager->persist($this->profesor);
        $this->entityManager->flush();

        // 1. Consultar a través del repositorio de la entidad base
        $repository = $this->entityManager->getRepository(Usuarios::class);
        $result = $repository->findOneBy(['correoElectronico' => $correo]);

        // 2. Aserciones de integridad
        self::assertNotNull($result);
        self::assertInstanceOf(Profesor::class, $result);
        self::assertSame($correo, $result->getCorreoElectronico());
        self::assertSame('contrasenya-de-prueba', $result->getContrasenya());
        self::assertContains('ROLE_PROFESOR', $result->getRoles());
        self::assertSame($this->aula->getId(), $result->getImparte()?->getId());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            $this->limpiarEntidades($this->entityManager, [$this->profesor, $this->aula]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
