<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Ruta de la candidatura a la Presidencia Municipal · Proceso Electoral Local 2026-2027 (Querétaro).
 *
 * Fechas y obligaciones copiadas del PDF «Ruta de la candidatura a la Presidencia Municipal PEL 2026-2027»
 * (documento de trabajo, diciembre de 2026), basado en el Calendario del Proceso Electoral Local del IEEQ
 * y, para la fiscalización, en el acuerdo INE/CG570/2026. Solo la ven los usuarios con permiso
 * explícito (users.ve_ruta_electoral), no un rol.
 */
class RutaElectoral
{
    /** Tipos de fecha, con su color en pantalla (como la leyenda del PDF). */
    public const TIPOS = [
        'precampana' => ['label' => 'Precampaña', 'chip' => 'bg-sky-100 text-sky-900'],
        'registro' => ['label' => 'Registro', 'chip' => 'bg-violet-100 text-violet-800'],
        'campana' => ['label' => 'Campaña', 'chip' => 'bg-blue-600 text-white'],
        'retiro' => ['label' => 'Retiro de propaganda', 'chip' => 'bg-amber-100 text-amber-900'],
        'veda' => ['label' => 'Veda', 'chip' => 'bg-slate-700 text-white'],
        'clave' => ['label' => 'Fecha límite / acto clave', 'chip' => 'bg-rose-600 text-white'],
        'fiscalizacion' => ['label' => 'Fiscalización INE', 'chip' => 'bg-emerald-100 text-emerald-900'],
        'autoridad' => ['label' => 'Actividad de autoridad o del partido', 'chip' => 'bg-slate-200 text-slate-800'],
    ];

    /**
     * Fechas de «La ruta en una sola vista» y «Mes por mes».
     *
     * @return list<array{clave: string, inicio: string, fin: ?string, titulo: string, tipo: string, detalle: string}>
     */
    public static function fechas(): array
    {
        return [
            ['clave' => 'topes', 'inicio' => '2027-01-01', 'fin' => '2027-01-13', 'tipo' => 'autoridad',
                'titulo' => 'Topes de gasto (IEEQ)', 'detalle' => 'El IEEQ fija los topes de gasto de precampaña.'],
            ['clave' => 'precampana', 'inicio' => '2027-01-14', 'fin' => '2027-02-12', 'tipo' => 'precampana',
                'titulo' => 'Precampaña (30 días)', 'detalle' => 'Inicia la precampaña el 14 de enero.'],
            ['clave' => 'retiro-precampana', 'inicio' => '2027-02-13', 'fin' => '2027-02-19', 'tipo' => 'retiro',
                'titulo' => 'Retiro de propaganda de precampaña', 'detalle' => 'Retirar toda la propaganda de precampaña. Art. 99 LEEQ.'],
            ['clave' => 'informe-precampana', 'inicio' => '2027-02-15', 'fin' => null, 'tipo' => 'fiscalizacion',
                'titulo' => 'Informe de gastos de precampaña', 'detalle' => 'Entregar el informe de gastos de precampaña a más tardar este día. INE/CG570/2026.'],
            ['clave' => 'separacion', 'inicio' => '2027-03-08', 'fin' => null, 'tipo' => 'clave',
                'titulo' => 'Separación de servidores públicos', 'detalle' => 'Si eres servidor(a) público(a) de los que señala la ley, separarte del cargo. Art. 14 fr. V LEEQ.'],
            ['clave' => 'programas-sociales', 'inicio' => '2027-04-04', 'fin' => null, 'tipo' => 'autoridad',
                'titulo' => 'Se suspende la propaganda gubernamental', 'detalle' => 'El gobierno suspende la difusión de programas sociales y propaganda gubernamental desde el 4 de abril.'],
            ['clave' => 'plataforma', 'inicio' => '2027-04-06', 'fin' => null, 'tipo' => 'autoridad',
                'titulo' => 'Plataforma electoral (partido)', 'detalle' => 'El partido registra su plataforma electoral. Art. 98 LEEQ.'],
            ['clave' => 'registro', 'inicio' => '2027-04-07', 'fin' => '2027-04-11', 'tipo' => 'registro',
                'titulo' => 'Registro de planillas', 'detalle' => 'El partido solicita el registro de la planilla ante el Consejo Municipal. Art. 175 LEEQ.'],
            ['clave' => 'materiales', 'inicio' => '2027-04-12', 'fin' => null, 'tipo' => 'autoridad',
                'titulo' => 'Informe de materiales de propaganda', 'detalle' => 'El partido informa los materiales de su propaganda de campaña.'],
            ['clave' => 'representantes', 'inicio' => '2027-04-16', 'fin' => '2027-05-24', 'tipo' => 'autoridad',
                'titulo' => 'Representantes ante casillas (INE)', 'detalle' => 'Registro de representantes de casilla; el 24 de mayo es el límite.'],
            ['clave' => 'procedencia', 'inicio' => '2027-04-18', 'fin' => null, 'tipo' => 'clave',
                'titulo' => 'Procedencia de registros', 'detalle' => 'El Consejo Municipal resuelve la procedencia. Art. 178 LEEQ.'],
            ['clave' => 'campana', 'inicio' => '2027-04-19', 'fin' => '2027-06-02', 'tipo' => 'campana',
                'titulo' => 'Campaña (45 días)', 'detalle' => '45 días de campaña, del 19 de abril al 2 de junio.'],
            ['clave' => 'sustitucion', 'inicio' => '2027-04-27', 'fin' => null, 'tipo' => 'clave',
                'titulo' => 'Límite para sustituir candidaturas', 'detalle' => 'Último día para sustituir candidaturas por renuncia. Art. 206 LEEQ.'],
            ['clave' => 'informe-campana', 'inicio' => '2027-05-06', 'fin' => null, 'tipo' => 'fiscalizacion',
                'titulo' => '1er informe de gastos de campaña', 'detalle' => 'Primer informe de gastos de campaña; los demás, en las fechas del acuerdo INE/CG570/2026.'],
            ['clave' => 'veda', 'inicio' => '2027-06-03', 'fin' => '2027-06-05', 'tipo' => 'veda',
                'titulo' => 'Veda electoral', 'detalle' => 'Ningún acto, propaganda ni proselitismo, por ningún medio. Art. 106 LEEQ.'],
            ['clave' => 'jornada', 'inicio' => '2027-06-06', 'fin' => null, 'tipo' => 'clave',
                'titulo' => 'Jornada electoral', 'detalle' => 'De 8:00 h al cierre de casillas.'],
            ['clave' => 'computo', 'inicio' => '2027-06-09', 'fin' => null, 'tipo' => 'autoridad',
                'titulo' => 'Cómputo municipal (desde el 9 de junio)', 'detalle' => 'Tener representación en el Consejo.'],
            ['clave' => 'retiro-campana', 'inicio' => '2027-07-06', 'fin' => null, 'tipo' => 'retiro',
                'titulo' => 'Retiro de propaganda de campaña (límite)', 'detalle' => 'Retirar toda la propaganda de campaña a más tardar este día. Art. 103 fr. XI LEEQ.'],
        ];
    }

    /**
     * «Tus obligaciones, etapa por etapa»: ✓ hacer · ✕ evitar.
     *
     * @return list<array{nombre: string, periodo: string, hacer: list<string>, evitar: list<string>}>
     */
    public static function etapas(): array
    {
        return [
            [
                'nombre' => '1. Precampaña',
                'periodo' => '14 ene – 12 feb',
                'hacer' => [
                    'Registrarte en el proceso interno conforme a la convocatoria del partido.',
                    'Identificarte siempre como precandidata/o y mencionar que es un proceso interno. Art. 99 LEEQ.',
                    'Dirigir mensajes a la militancia, sin llamar al voto de la ciudadanía en general. Jur. 4/2018 y 2/2023 TEPJF.',
                    'Respetar el tope de gastos de precampaña que fije el IEEQ (1–13 ene).',
                    'Registrar cada gasto en el Sistema Integral de Fiscalización (SIF) del INE.',
                ],
                'evitar' => [
                    'No usar espectaculares, lonas, bardas, pantallas, vehículos, cápsulas de cine ni medios análogos, ni artículos promocionales utilitarios de material distinto al textil. Art. 99 LEEQ.',
                    'No contratar radio ni TV.',
                ],
            ],
            [
                'nombre' => '2. Intercampaña',
                'periodo' => '13 feb – 18 abr',
                'hacer' => [
                    '13–19 feb: retirar toda la propaganda de precampaña. Art. 99 LEEQ.',
                    '15 feb: entregar el informe de gastos de precampaña. INE/CG570/2026.',
                    '8 mar: si eres servidor(a) público(a) de los que señala la ley, separarte del cargo. Art. 14 fr. V LEEQ.',
                    'Integrar con el partido la documentación de toda la planilla (propietarios y suplentes).',
                ],
                'evitar' => [
                    'No hacer actos anticipados de campaña: ni llamados al voto ni propuestas al electorado.',
                ],
            ],
            [
                'nombre' => '3. Registro',
                'periodo' => '7 – 18 abr',
                'hacer' => [
                    '6 abr: el partido registra su plataforma electoral. Art. 98 LEEQ.',
                    '7–11 abr: el partido solicita el registro de la planilla ante el Consejo Municipal. Art. 175 LEEQ.',
                    'Planilla completa: Presidencia, una Sindicatura y Regidurías, con paridad vertical y horizontal. Art. 20 LEEQ; Jur. 7/2015.',
                    '12 abr: el partido informa los materiales de su propaganda de campaña.',
                    '18 abr: el Consejo Municipal resuelve la procedencia. Art. 178 LEEQ.',
                ],
                'evitar' => [],
            ],
            [
                'nombre' => '4. Campaña',
                'periodo' => '19 abr – 2 jun · 45 días',
                'hacer' => [
                    'Capturar tu información en «Candidatas y candidatos, conóceles» del IEEQ.',
                    'Propaganda impresa reciclable y biodegradable. Art. 92 LEEQ.',
                    'Respetar el tope de gastos de campaña y reportar en tiempo real en el SIF.',
                    '6 may: primer informe de gastos de campaña; los demás, en las fechas del acuerdo. INE/CG570/2026.',
                    'Coordinar con el partido a tus representantes de casilla (registro 16 abr – 24 may).',
                    '27 abr: último día para sustituir candidaturas por renuncia. Art. 206 LEEQ.',
                ],
                'evitar' => [
                    'Desde el 19 abr no difundir programas sociales ni propaganda gubernamental (el gobierno los suspende desde el 4 abr).',
                ],
            ],
            [
                'nombre' => '5. Veda, jornada y cierre',
                'periodo' => '3 jun – 6 jul',
                'hacer' => [
                    '6 jun: jornada electoral, de 8:00 h al cierre de casillas.',
                    'Desde 9 jun: cómputo municipal; tener representación en el Consejo.',
                    '6 jul: retirar toda la propaganda de campaña. Art. 103 fr. XI LEEQ.',
                ],
                'evitar' => [
                    '3–5 jun: veda. Ningún acto, propaganda ni proselitismo, por ningún medio. Art. 106 LEEQ.',
                    'Del 3 jun al cierre de casillas no se publican encuestas. Art. 107 LEEQ.',
                ],
            ],
        ];
    }

    /** «Líneas rojas» del PDF. @return list<string> */
    public static function lineasRojas(): array
    {
        return [
            'Actos anticipados de campaña: pedir el voto o presentar propuestas al electorado antes del 19 de abril, también en redes. El TEPJF ha sancionado posts orgánicos de precandidaturas únicas (SM-JE-133/2021).',
            'Propaganda prohibida en precampaña (art. 99 LEEQ): espectaculares, lonas, bardas, pantallas, vehículos, cápsulas de cine, medios análogos y artículos promocionales utilitarios de material distinto al textil. Tampoco se puede contratar radio o TV en ningún momento.',
            'Rebasar el tope de gastos de campaña. Es causa de nulidad cuando el rebase supera el 5% del monto autorizado. La violación se presume determinante si la diferencia de votos entre el primero y el segundo lugar es menor a 5% (art. 41 base VI CPEUM; Jur. 2/2018).',
            'Uso de recursos públicos o promoción personalizada como servidor(a) público(a) (art. 134 CPEUM).',
            'Propaganda en veda (3 al 5 de junio) o el día de la jornada.',
            'Violencia política contra las mujeres en razón de género y propaganda con estereotipos discriminatorios.',
            'Dejar propaganda después de los plazos. El municipio la retira y el costo se cobra al responsable.',
        ];
    }

    /** «Fiscalización ante el INE». @return list<string> */
    public static function fiscalizacion(): array
    {
        return [
            'Registrar cada ingreso y gasto en el SIF en tiempo real (internet y redes incluidos).',
            'Entregar a tiempo los informes. La entrega tardía es falta sustantiva (Jur. 9/2016).',
            'Precampaña: informe a más tardar el 15 de febrero.',
            'Campaña: primer informe a más tardar el 6 de mayo; los siguientes, en las fechas del acuerdo.',
            'Conservar contratos, facturas, muestras y evidencia fotográfica de eventos y propaganda.',
            'Los eventos públicos se reportan en la agenda del SIF con anticipación.',
        ];
    }

    /** «Lista de verificación». @return array<string, list<string>> */
    public static function verificacion(): array
    {
        return [
            'Antes del 14 de enero' => [
                'Conocer la convocatoria interna del partido y sus plazos.',
                'Designar responsable de finanzas y acceso al SIF.',
                'Conocer los topes de gasto aprobados por el IEEQ.',
                'Revisar redes sociales: nada que pueda leerse como llamado al voto.',
                'Definir si debes separarte de un cargo público.',
            ],
            'Antes del 7 de abril' => [
                'Propaganda de precampaña retirada (19 feb).',
                'Informe de precampaña entregado (15 feb).',
                'Expediente de toda la planilla completo, con paridad.',
                'Propaganda de campaña con materiales reciclables y biodegradables.',
                'Agenda de arranque lista para el 19 de abril.',
            ],
            'Durante y después de la campaña' => [
                'Perfil capturado en «Conóceles».',
                'Gastos registrados en tiempo real; informes entregados.',
                'Representantes de casilla registrados (24 may).',
                'Equipo listo para veda, jornada y cómputo.',
                'Propaganda retirada a más tardar el 6 de julio.',
            ],
        ];
    }

    /**
     * Marcas para el calendario mensual: cada fecha sale el día que empieza y, si es un periodo,
     * también el día que termina.
     *
     * @return Collection<string, Collection<int, array{titulo: string, tipo: string, detalle: string, clave: string}>>
     */
    public static function porDia(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $marcas = [];
        $desde = $from->toDateString();
        $hasta = $to->toDateString();

        foreach (self::fechas() as $f) {
            $periodo = $f['fin'] ? ' ('.self::rango($f).')' : '';
            if ($f['inicio'] >= $desde && $f['inicio'] <= $hasta) {
                $marcas[$f['inicio']][] = ['clave' => $f['clave'], 'tipo' => $f['tipo'], 'detalle' => $f['detalle'],
                    'titulo' => ($f['fin'] ? 'Inicia: ' : '').$f['titulo'].$periodo];
            }
            if ($f['fin'] && $f['fin'] >= $desde && $f['fin'] <= $hasta) {
                $marcas[$f['fin']][] = ['clave' => $f['clave'], 'tipo' => $f['tipo'], 'detalle' => $f['detalle'],
                    'titulo' => 'Termina: '.$f['titulo'].$periodo];
            }
        }

        return collect($marcas)->map(fn ($list) => collect($list));
    }

    /** «14 ene – 12 feb», «6 jun». */
    public static function rango(array $fecha): string
    {
        $meses = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $corta = function (string $d) use ($meses) {
            $c = CarbonImmutable::parse($d);

            return $c->day.' '.$meses[$c->month];
        };
        $texto = $corta($fecha['inicio']);

        return $fecha['fin'] ? $texto.' – '.$corta($fecha['fin']) : $texto;
    }
}
