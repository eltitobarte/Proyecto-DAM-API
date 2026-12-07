<?php

namespace App\Tests\Integration;

use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\RegistroDiario;
use App\Entity\TutorLegal;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class RegistroDiarioRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;
    private ?Aula $aula = null;
    private ?TutorLegal $tutor = null;
    private ?Alumnos $alumno = null;
    private ?RegistroDiario $registro = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->exigirTabla($this->entityManager, 'registro_diario');
        $this->exigirColumna($this->entityManager, 'registro_diario', 'siesta');
        $this->exigirColumna($this->entityManager, 'registro_diario', 'animo');
    }

    public function testPersistAndRelationalIntegrity(): void
    {
        $sufijo = $this->sufijoUnico();

        // 1. Crear y rellenar las entidades relacionadas obligatorias
        $this->aula = (new Aula())
            ->setAulaNombre('Aula Registro '.$sufijo)
            ->setCapacidadMaxima(20);

        $this->tutor = (new TutorLegal())
            ->setNombre('Marta')
            ->setApellidos('Sanz Gil')
            ->setCorreoElectronico('tutor.registro.'.$sufijo.'@guarderia.test')
            ->setContrasenya('contrasenya-de-prueba');

        $this->alumno = (new Alumnos())
            ->setNombre('Hugo')
            ->setApellidos('Sanz Gil')
            ->setFechaNacimiento(new \DateTime('2023-05-10'))
            ->setActivo(true)
            ->setAulaCodigo($this->aula)
            ->setTutorLegalCodigo($this->tutor);

        // 2. Crear el registro diario con los nuevos campos
        $this->registro = (new RegistroDiario())
            ->setFecha(new \DateTime('today'))
            ->setComida('Puré de verduras y pollo')
            ->setSiesta('Durmió 90 minutos después de comer.')
            ->setAnimo(RegistroDiario::ANIMO_FELIZ)
            ->setAlumno($this->alumno);

        $this->entityManager->persist($this->aula);
        $this->entityManager->persist($this->tutor);
        $this->entityManager->persist($this->alumno);
        $this->entityManager->persist($this->registro);
        $this->entityManager->flush();

        // 3. Consultar a través del repositorio de Doctrine
        $repository = $this->entityManager->getRepository(RegistroDiario::class);
        $result = $repository->find($this->registro->getId());

        // 4. Aserciones de persistencia e integridad referencial
        self::assertNotNull($result);
        self::assertSame('Durmió 90 minutos después de comer.', $result->getSiesta());
        self::assertSame(RegistroDiario::ANIMO_FELIZ, $result->getAnimo());
        self::assertSame($this->alumno->getId(), $result->getAlumno()->getId());
    }

    protected function tearDown(): void
    {
        if (null !== $this->entityManager) {
            // El registro y el alumno deben eliminarse antes que su aula y su tutor (claves foráneas).
            $this->limpiarEntidades($this->entityManager, [$this->registro, $this->alumno, $this->tutor, $this->aula]);
        }

        parent::tearDown();
        $this->entityManager = null;
    }
}
