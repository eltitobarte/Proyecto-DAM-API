<?php

namespace App\Tests\Integration;

use App\Entity\Alergias;
use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\TutorLegal;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AlergiasRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;
    private ?TutorLegal $tutor = null;
    private ?Alumnos $alumno = null;
    private ?Alergias $alergia = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'alergias');
        $this->exigirColumna($this->entityManager, 'alergias', 'tipo');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $sufijo = $this->sufijoUnico();

        // 1. Crear y rellenar las entidades relacionadas obligatorias
        $this->aula = (new Aula())
            ->setAulaNombre('Aula Alergias '.$sufijo)
            ->setCapacidadMaxima(20);

        $this->tutor = (new TutorLegal())
            ->setNombre('Lucía')
            ->setApellidos('Martín Ruiz')
            ->setCorreoElectronico('tutor.alergias.'.$sufijo.'@guarderia.test')
            ->setContrasenya('contrasenya-de-prueba');

        $this->alumno = (new Alumnos())
            ->setNombre('Pablo')
            ->setApellidos('Martín Ruiz')
            ->setFechaNacimiento(new \DateTime('2023-02-15'))
            ->setActivo(true)
            ->setAulaCodigo($this->aula)
            ->setTutorLegalCodigo($this->tutor);

        // 2. Crear la alergia asignando el nuevo campo tipo y su relación obligatoria
        $this->alergia = (new Alergias())
            ->setAlergia('Frutos secos')
            ->setTipo(Alergias::TIPO_MEDICACION)
            ->setAlumno($this->alumno);

        $this->entityManager->persist($this->aula);
        $this->entityManager->persist($this->tutor);
        $this->entityManager->persist($this->alumno);
        $this->entityManager->persist($this->alergia);
        $this->entityManager->flush();

        // 3. Consultar a través del repositorio de Doctrine
        $repository = $this->entityManager->getRepository(Alergias::class);
        $result = $repository->find($this->alergia->getId());

        // 4. Aserciones de persistencia e integridad referencial
        self::assertNotNull($result);
        self::assertSame('Frutos secos', $result->getAlergia());
        self::assertSame(Alergias::TIPO_MEDICACION, $result->getTipo());
        self::assertSame($this->alumno->getId(), $result->getAlumno()->getId());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            // La alergia y el alumno deben eliminarse antes que su aula y su tutor (claves foráneas).
            $this->limpiarEntidades($this->entityManager, [$this->alergia, $this->alumno, $this->tutor, $this->aula]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
