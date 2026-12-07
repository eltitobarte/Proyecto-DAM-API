<?php

namespace App\Tests\Integration;

use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\TutorLegal;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AlumnosRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;
    private ?TutorLegal $tutor = null;
    private ?Alumnos $alumno = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'alumnos');
        $this->exigirColumna($this->entityManager, 'alumnos', 'tarjeta_sanitaria');
        $this->exigirColumna($this->entityManager, 'alumnos', 'telefono_pediatra');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $sufijo = $this->sufijoUnico();
        $nombreAula = 'Aula Cuna '.$sufijo;

        // 1. Crear y rellenar las entidades relacionadas obligatorias
        $this->aula = (new Aula())
            ->setAulaNombre($nombreAula)
            ->setCapacidadMaxima(20);

        $this->tutor = (new TutorLegal())
            ->setNombre('María')
            ->setApellidos('López Pérez')
            ->setCorreoElectronico('tutor.'.$sufijo.'@guarderia.test')
            ->setContrasenya('contrasenya-de-prueba');

        // 2. Crear el alumno asignando todos sus campos y relaciones obligatorias
        $this->alumno = (new Alumnos())
            ->setNombre('Carlos')
            ->setApellidos('Gómez Pérez')
            ->setFechaNacimiento(new \DateTime('2023-05-10'))
            ->setActivo(true)
            ->setTarjetaSanitaria(12345678)
            ->setTelefonoPediatra('600112233')
            ->setAulaCodigo($this->aula)
            ->setTutorLegalCodigo($this->tutor);

        $this->entityManager->persist($this->aula);
        $this->entityManager->persist($this->tutor);
        $this->entityManager->persist($this->alumno);
        $this->entityManager->flush();

        // 3. Consultar a través del repositorio de Doctrine
        $repository = $this->entityManager->getRepository(Alumnos::class);
        $result = $repository->find($this->alumno->getId());

        // 4. Aserciones de persistencia e integridad referencial
        self::assertNotNull($result);
        self::assertSame('Carlos', $result->getNombre());
        self::assertSame('Gómez Pérez', $result->getApellidos());
        self::assertTrue($result->isActivo());
        self::assertSame(12345678, $result->getTarjetaSanitaria());
        self::assertSame('600112233', $result->getTelefonoPediatra());
        self::assertSame($nombreAula, $result->getAulaCodigo()->getAulaNombre());
        self::assertSame($this->tutor->getId(), $result->getTutorLegalCodigo()->getId());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            // El alumno debe eliminarse antes que su aula y su tutor (claves foráneas).
            $this->limpiarEntidades($this->entityManager, [$this->alumno, $this->tutor, $this->aula]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
