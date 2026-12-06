<?php

namespace App\Controller;

use App\Entity\Alergenos;
use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\Menu;
use App\Repository\AlumnosRepository;
use App\Repository\AulaRepository;
use App\Repository\ComidaRepository;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/API_BASE/menus')]
final class MenuController extends AbstractApiController
{
    /**
     * Nombres de los días de la semana indexados por el número ISO del día.
     */
    private const DIAS_SEMANA = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miercoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sabado',
        7 => 'domingo',
    ];

    private const MAX_NOMBRE_MENU = 255;
    private const MAX_ALERGENO = 50;

    public function __construct(
        private readonly MenuRepository $menus,
        private readonly ComidaRepository $comidas,
        private readonly AlumnosRepository $alumnos,
        private readonly AulaRepository $aulas,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_menus_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $alergeno = $this->textoQuery($request, 'alergeno');
        $buscar = $this->textoQuery($request, 'buscar');

        $menus = $this->menus->findFiltrado($alergeno, $buscar);

        return $this->json([
            'total' => \count($menus),
            'menus' => array_map($this->menuToArray(...), $menus),
        ], JsonResponse::HTTP_OK);
    }

    #[Route('/alergenos', name: 'api_menus_alergenos', methods: ['GET'])]
    public function alergenos(Request $request): JsonResponse
    {
        $buscar = $this->textoQuery($request, 'buscar');
        $catalogo = $this->menus->findNombresAlergenos($buscar);

        return $this->json([
            'total' => \count($catalogo),
            'alergenos' => $catalogo,
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Menús servidos durante una semana completa, agrupados por día.
     */
    #[Route('/semana', name: 'api_menus_semana', methods: ['GET'])]
    public function semana(Request $request): JsonResponse
    {
        $errores = [];

        $desde = $this->parseInicioSemana($request->query->get('desde'), $errores);
        $alumno = $this->resolverAlumno($request->query->get('alumno'), $errores);
        $aula = $this->resolverAula($request->query->get('aula'), $errores);

        if ($alumno !== null && $aula !== null) {
            $errores['general'][] = 'Indica un alumno o un aula, no ambos a la vez.';
        }

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        $hasta = $desde->modify('+6 days');
        $comidas = $this->comidas->findEnRango($desde, $hasta, $alumno, $aula);

        $comidasPorFecha = [];

        foreach ($comidas as $comida) {
            $fecha = $comida->getFecha()?->format('Y-m-d');

            if ($fecha === null || $comida->getMenu() === null) {
                continue;
            }

            $comidasPorFecha[$fecha][] = $comida;
        }

        $alergiasAlumno = $this->nombresAlergias($alumno);
        $dias = [];
        $alertas = [];

        for ($indice = 0; $indice < 7; ++$indice) {
            $fecha = $desde->modify(sprintf('+%d days', $indice));
            $clave = $fecha->format('Y-m-d');
            $menusDelDia = [];
            $menusVistos = [];

            foreach ($comidasPorFecha[$clave] ?? [] as $comida) {
                $menu = $comida->getMenu();

                if ($menu === null) {
                    continue;
                }

                $menuId = (int) $menu->getId();

                if (isset($menusVistos[$menuId])) {
                    continue;
                }

                $menusVistos[$menuId] = true;
                $nombresAlergenos = $this->nombresAlergenos($menu);
                $coincidencias = [];

                foreach ($nombresAlergenos as $nombreAlergeno) {
                    if (isset($alergiasAlumno[mb_strtolower(trim($nombreAlergeno))])) {
                        $coincidencias[] = $nombreAlergeno;
                        $alertas[] = [
                            'fecha' => $clave,
                            'menu' => $menu->getMenu(),
                            'alergeno' => $nombreAlergeno,
                        ];
                    }
                }

                $menusDelDia[] = [
                    'id' => $menu->getId(),
                    'menu' => $menu->getMenu(),
                    'alergenos' => $nombresAlergenos,
                    'alertaAlergia' => $coincidencias !== [],
                    'alergenosCoincidentes' => $coincidencias,
                ];
            }

            $dias[] = [
                'fecha' => $clave,
                'diaSemana' => self::DIAS_SEMANA[(int) $fecha->format('N')],
                'menus' => $menusDelDia,
            ];
        }

        return $this->json([
            'desde' => $desde->format('Y-m-d'),
            'hasta' => $hasta->format('Y-m-d'),
            'alumno' => $alumno !== null ? $this->alumnoToArray($alumno) : null,
            'aula' => $aula !== null ? $this->aulaToArray($aula) : null,
            'totalMenus' => array_sum(array_map(static fn (array $dia): int => \count($dia['menus']), $dias)),
            'dias' => $dias,
            'alertas' => $alertas,
        ], JsonResponse::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_menus_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $menu = $this->menus->find($id);

        if ($menu === null) {
            return $this->json(['message' => 'Menú no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($this->menuToArray($menu), JsonResponse::HTTP_OK);
    }

    #[Route('', name: 'api_menus_create', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        $datos = $this->jsonBody($request);
        $errores = [];
        $menu = new Menu();

        $alergenos = $this->aplicarDatos($menu, $datos, false, $errores);

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        $this->reemplazarAlergenos($menu, $alergenos ?? []);
        $this->entityManager->persist($menu);
        $this->entityManager->flush();

        return $this->json(
            $this->menuToArray($menu),
            JsonResponse::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_menus_get', ['id' => $menu->getId()])]
        );
    }

    #[Route('/{id}', name: 'api_menus_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        return $this->actualizar($id, $request, false);
    }

    #[Route('/{id}', name: 'api_menus_patch', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function patch(int $id, Request $request): JsonResponse
    {
        return $this->actualizar($id, $request, true);
    }

    #[Route('/{id}', name: 'api_menus_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function destroy(int $id): Response
    {
        $menu = $this->menus->find($id);

        if ($menu === null) {
            return $this->json(['message' => 'Menú no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($menu);
        $this->entityManager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    private function actualizar(int $id, Request $request, bool $parcial): JsonResponse
    {
        $menu = $this->menus->find($id);

        if ($menu === null) {
            return $this->json(['message' => 'Menú no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $datos = $this->jsonBody($request);
        $errores = [];

        if ($parcial && array_intersect(array_keys($datos), ['menu', 'nombre', 'alergenos']) === []) {
            return $this->respuestaErrores(['general' => ['No se ha enviado ningún campo actualizable (menu o alergenos).']]);
        }

        $alergenos = $this->aplicarDatos($menu, $datos, $parcial, $errores);

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        if ($alergenos !== null) {
            $this->reemplazarAlergenos($menu, $alergenos);
        }

        $this->entityManager->flush();

        return $this->json($this->menuToArray($menu), JsonResponse::HTTP_OK);
    }

    /**
     * Aplica los datos recibidos al menú.
     *
     * @param array<string, mixed> $datos
     * @param array<string, string[]> $errores
     *
     * @return string[]|null lista de alérgenos normalizada o null si el campo no se ha enviado
     */
    private function aplicarDatos(Menu $menu, array $datos, bool $parcial, array &$errores): ?array
    {
        if (!$parcial || array_key_exists('menu', $datos) || array_key_exists('nombre', $datos)) {
            $nombre = $datos['menu'] ?? $datos['nombre'] ?? null;

            if (!\is_string($nombre) || trim($nombre) === '') {
                $errores['menu'][] = 'El nombre del menú es obligatorio.';
            } elseif (mb_strlen(trim($nombre)) > self::MAX_NOMBRE_MENU) {
                $errores['menu'][] = sprintf('El nombre del menú no puede superar los %d caracteres.', self::MAX_NOMBRE_MENU);
            } else {
                $menu->setMenu(trim($nombre));
            }
        }

        if (!array_key_exists('alergenos', $datos)) {
            return null;
        }

        return $this->normalizarAlergenos($datos['alergenos'], $errores);
    }

    /**
     * @param array<string, string[]> $errores
     *
     * @return string[]
     */
    private function normalizarAlergenos(mixed $valor, array &$errores): array
    {
        if ($valor === null) {
            return [];
        }

        if (!\is_array($valor)) {
            $errores['alergenos'][] = 'Los alérgenos deben enviarse como una lista de textos.';
            return [];
        }

        $normalizados = [];

        foreach ($valor as $posicion => $alergeno) {
            if (!\is_string($alergeno) || trim($alergeno) === '') {
                $errores['alergenos'][] = sprintf('El alérgeno en la posición %s no es un texto válido.', (string) $posicion);
                continue;
            }

            $texto = trim($alergeno);

            if (mb_strlen($texto) > self::MAX_ALERGENO) {
                $errores['alergenos'][] = sprintf('El alérgeno "%s" no puede superar los %d caracteres.', $texto, self::MAX_ALERGENO);
                continue;
            }

            $clave = mb_strtolower($texto);

            if (isset($normalizados[$clave])) {
                $errores['alergenos'][] = sprintf('El alérgeno "%s" está repetido.', $texto);
                continue;
            }

            $normalizados[$clave] = $texto;
        }

        return array_values($normalizados);
    }

    /**
     * Sustituye por completo la lista de alérgenos del menú.
     *
     * @param string[] $nombres
     */
    private function reemplazarAlergenos(Menu $menu, array $nombres): void
    {
        foreach ($menu->getAlergenos()->toArray() as $alergeno) {
            $menu->removeAlergeno($alergeno);
        }

        foreach ($nombres as $nombre) {
            $menu->addAlergeno((new Alergenos())->setAlergeno($nombre));
        }
    }

    /**
     * @return string[]
     */
    private function nombresAlergenos(Menu $menu): array
    {
        $nombres = [];

        foreach ($menu->getAlergenos() as $alergeno) {
            $nombre = $alergeno->getAlergeno();

            if ($nombre !== null && $nombre !== '') {
                $nombres[] = $nombre;
            }
        }

        return $nombres;
    }

    /**
     * Devuelve las alergias del alumno indexadas en minúsculas para compararlas con los alérgenos.
     *
     * @return array<string, string>
     */
    private function nombresAlergias(?Alumnos $alumno): array
    {
        if ($alumno === null) {
            return [];
        }

        $alergias = [];

        foreach ($alumno->getAlergias() as $alergia) {
            $nombre = $alergia->getAlergia();

            if ($nombre !== null && $nombre !== '') {
                $alergias[mb_strtolower(trim($nombre))] = $nombre;
            }
        }

        return $alergias;
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function parseInicioSemana(mixed $valor, array &$errores): \DateTimeImmutable
    {
        $hoy = new \DateTimeImmutable('today');

        if ($valor === null || $valor === '') {
            return $hoy->modify('monday this week');
        }

        if (!\is_string($valor) || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($valor)) !== 1) {
            $errores['desde'][] = 'La fecha debe tener el formato YYYY-MM-DD.';
            return $hoy->modify('monday this week');
        }

        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($valor));
        $erroresPhp = \DateTimeImmutable::getLastErrors();

        if ($fecha === false || ($erroresPhp !== false && ($erroresPhp['warning_count'] > 0 || $erroresPhp['error_count'] > 0))) {
            $errores['desde'][] = 'La fecha indicada no es válida.';
            return $hoy->modify('monday this week');
        }

        return $fecha->modify('monday this week');
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function resolverAlumno(mixed $valor, array &$errores): ?Alumnos
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!\is_int($valor) && !(\is_string($valor) && ctype_digit($valor))) {
            $errores['alumno'][] = 'El identificador del alumno no es válido.';
            return null;
        }

        $alumno = $this->alumnos->find((int) $valor);

        if ($alumno === null) {
            $errores['alumno'][] = 'El alumno indicado no existe.';
        }

        return $alumno;
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function resolverAula(mixed $valor, array &$errores): ?Aula
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!\is_int($valor) && !(\is_string($valor) && ctype_digit($valor))) {
            $errores['aula'][] = 'El identificador del aula no es válido.';
            return null;
        }

        $aula = $this->aulas->find((int) $valor);

        if ($aula === null) {
            $errores['aula'][] = 'El aula indicada no existe.';
        }

        return $aula;
    }

    private function textoQuery(Request $request, string $campo): ?string
    {
        $valor = $request->query->get($campo);

        if ($valor === null || $valor === '') {
            return null;
        }

        return \is_string($valor) ? $valor : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function menuToArray(Menu $menu): array
    {
        return [
            'id' => $menu->getId(),
            'menu' => $menu->getMenu(),
            'alergenos' => $this->nombresAlergenos($menu),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function alumnoToArray(Alumnos $alumno): array
    {
        $aula = $alumno->getAulaCodigo();

        return [
            'id' => $alumno->getId(),
            'nombre' => $alumno->getNombre(),
            'apellidos' => $alumno->getApellidos(),
            'aula' => $aula !== null ? $this->aulaToArray($aula) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aulaToArray(Aula $aula): array
    {
        return [
            'id' => $aula->getId(),
            'aulaNombre' => $aula->getAulaNombre(),
        ];
    }
}
