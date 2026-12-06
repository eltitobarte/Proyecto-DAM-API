<?php

namespace App\Tests\Integration;

use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\Incidencias;
use App\Entity\RegistroDiario;
use App\Entity\TutorLegal;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class IncidenciasRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;
    private ?TutorLegal $tutor = null;
    private ?Alumnos $alumno = null;
    private ?RegistroDiario $registro = null;
    private ?Incidencias $incidencia = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'incidencias');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $sufijo = $this->sufijoUnico();

        // 1. Cadena de relaciones obligatorias: aula + tutor -> alumno -> registro diario
        $this->aula = (new Aula())
            ->setAulaNombre('Aula incidencias '.$sufijo)
            ->setCapacidadMaxima(18);

        $this->tutor = (new TutorLegal())
            ->setNombre('Ana')
            ->setApellidos('Ruiz Santos')
            ->setCorreoElectronico('tutor.incidencias.'.$sufijo.'@guarderia.test')
            ->setContrasenya('contrasenya-de-prueba');

        $this->alumno = (new Alumnos())
            ->setNombre('Lucía')
            ->setApellidos('Santos Ruiz')
            ->setFechaNacimiento(new \DateTime('2023-02-01'))
            ->setActivo(true)
            ->setAulaCodigo($this->aula)
            ->setTutorLegalCodigo($this->tutor);

        $this->registro = (new RegistroDiario())
            ->setFecha(new \DateTime('today'))
            ->setAlumno($this->alumno);

        // 2. Crear la incidencia asociada al registro diario
        $this->incidencia = (new Incidencias())
            ->setIncidencia('Retraso en la recogida')
            ->setRegistroDiario($this->registro);

        $this->entityManager->persist($this->aula);
        $this->entityManager->persist($this->tutor);
        $this->entityManager->persist($this->alumno);
        $this->entityManager->persist($this->registro);
        $this->entityManager->persist($this->incidencia);
        $this->entityManager->flush();

        // 3. Consultar a través del repositorio de Doctrine
        $repository = $this->entityManager->getRepository(Incidencias::class);
        $result = $repository->find($this->incidencia->getId());

        // 4. Aserciones de integridad
        self::assertNotNull($result);
        self::assertSame('Retraso en la recogida', $result->getIncidencia());
        self::assertSame($this->registro->getId(), $result->getRegistroDiario()->getId());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            $this->limpiarEntidades($this->entityManager, [
                $this->incidencia,
                $this->registro,
                $this->alumno,
                $this->tutor,
                $this->aula,
            ]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
