<?php

namespace App\Tests\Integration;

use App\Entity\Comida;
use App\Entity\Menu;
use App\Repository\ComidaRepository;
use App\Repository\MenuRepository;
use App\Tests\Integration\Traits\RequiereEsquemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class MenuRepositoryIntegrationTest extends KernelTestCase
{
    use RequiereEsquemaTrait;

    private ?EntityManagerInterface $entityManager = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
    }

    public function testElListadoDeMenusDevuelveUnArray(): void
    {
        $menus = $this->menuRepository()->findFiltrado();

        self::assertIsArray($menus);

        foreach ($menus as $menu) {
            self::assertInstanceOf(Menu::class, $menu);
        }
    }

    public function testElListadoDeMenusAdmiteFiltroPorAlergeno(): void
    {
        self::assertIsArray($this->menuRepository()->findFiltrado('lactosa', null));
        self::assertIsArray($this->menuRepository()->findFiltrado(null, 'puré'));
    }

    public function testElCatalogoDeAlergenosDevuelveNombreYTotal(): void
    {
        foreach ($this->menuRepository()->findNombresAlergenos() as $alergeno) {
            self::assertArrayHasKey('alergeno', $alergeno);
            self::assertArrayHasKey('total', $alergeno);
            self::assertIsInt($alergeno['total']);
        }
    }

    public function testLasComidasDeLaSemanaSeAgrupanPorFecha(): void
    {
        $desde = new \DateTimeImmutable('2026-12-07');
        $comidas = $this->comidaRepository()->findEnRango($desde, $desde->modify('+6 days'));

        self::assertIsArray($comidas);

        foreach ($comidas as $comida) {
            self::assertInstanceOf(Comida::class, $comida);
            self::assertNotNull($comida->getMenu());
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager = null;
    }

    private function menuRepository(): MenuRepository
    {
        self::assertNotNull($this->entityManager);
        $this->exigirTabla($this->entityManager, 'menu');
        $this->exigirTabla($this->entityManager, 'alergenos');
        $this->exigirColumna($this->entityManager, 'alergenos', 'menu_id');

        /** @var MenuRepository $repositorio */
        $repositorio = $this->entityManager->getRepository(Menu::class);

        return $repositorio;
    }

    private function comidaRepository(): ComidaRepository
    {
        self::assertNotNull($this->entityManager);
        $this->exigirTabla($this->entityManager, 'comida');
        $this->exigirColumna($this->entityManager, 'comida', 'menu_id');

        /** @var ComidaRepository $repositorio */
        $repositorio = $this->entityManager->getRepository(Comida::class);

        return $repositorio;
    }
}
