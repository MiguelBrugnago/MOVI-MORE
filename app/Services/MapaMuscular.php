<?php

declare(strict_types=1);

namespace App\Services;

final class MapaMuscular
{
    // Os códigos destas regiões identificam a porção ou os músculos representados pelo contorno.
    public const REGIOES = [
        'peitoral_clavicular' => ['Peitoral clavicular', []],
        'peitoral_esternocostal' => ['Peitoral esternocostal', []],
        'deltoide_anterior' => ['Deltoide anterior', ['deltoide_anterior']],
        'deltoide_lateral' => ['Deltoide lateral', ['deltoide_lateral']],
        'deltoide_posterior' => ['Deltoide posterior', ['deltoide_posterior']],
        'biceps' => ['Bíceps', ['biceps_braquial']],
        'braquial' => ['Braquial', ['braquial']],
        'triceps' => ['Tríceps', ['triceps_braquial']],
        'flexores' => ['Flexores do antebraço', ['flexor_radial_carpo', 'flexor_ulnar_carpo']],
        'braquiorradial' => ['Braquiorradial', ['braquiorradial']],
        'extensores' => ['Extensores do antebraço', ['extensor_dedos', 'extensor_radial_curto_carpo', 'extensor_radial_longo_carpo', 'extensor_ulnar_carpo']],
        'reto_abdominal' => ['Reto abdominal', ['reto_abdominal']],
        'obliquos' => ['Oblíquos', ['obliquo_externo', 'obliquo_interno']],
        'serratil' => ['Serrátil anterior', ['serratil_anterior']],
        'infraespinal' => ['Infraespinal', ['infraespinal']],
        'dorsais' => ['Dorsais', ['latissimo_dorso']],
        'trapezio_superior' => ['Trapézio superior', ['trapezio_superior']],
        'trapezio_medio' => ['Trapézio médio', ['trapezio_medio']],
        'trapezio_inferior' => ['Trapézio inferior', ['trapezio_inferior']],
        'lombar' => ['Lombar', ['eretores_espinha', 'multifidos', 'quadrado_lombar']],
        'reto_femoral' => ['Reto femoral', ['reto_femoral']],
        'vasto_lateral' => ['Vasto lateral', ['vasto_lateral']],
        'vasto_medial' => ['Vasto medial', ['vasto_medial']],
        'adutores' => ['Adutores', ['adutor_longo', 'adutor_curto', 'adutor_magno', 'gracil', 'pectineo']],
        'biceps_femoral' => ['Bíceps femoral', ['biceps_femoral']],
        'posteriores_mediais' => ['Posteriores mediais da coxa', ['semitendinoso', 'semimembranoso']],
        'gluteo_maximo' => ['Glúteo máximo', ['gluteo_maximo']],
        'gluteos_laterais' => ['Glúteos médio e mínimo', ['gluteo_medio', 'gluteo_minimo']],
        'gastrocnemio' => ['Gastrocnêmio', ['gastrocnemio']],
        'soleo' => ['Sóleo', ['soleo']],
        'tibial_anterior' => ['Tibial anterior', ['tibial_anterior']],
        'pescoco' => ['Esternocleidomastoideo', ['esternocleidomastoideo']],
        'tensor_fascia_lata' => ['Tensor da fáscia lata', ['tensor_fascia_lata']],
    ];

    // Referência de cor do músculo inteiro quando a métrica da porção não é positiva.
    public const MUSCULOS_INTEIROS = [
        'peitoral_clavicular' => 'peitoral_maior',
        'peitoral_esternocostal' => 'peitoral_maior',
        'deltoide_anterior' => 'deltoide',
        'deltoide_lateral' => 'deltoide',
        'deltoide_posterior' => 'deltoide',
        'trapezio_superior' => 'trapezio',
        'trapezio_medio' => 'trapezio',
        'trapezio_inferior' => 'trapezio',
    ];

    public static function grupoDoCatalogo(string $codigo): string
    {
        return match ($codigo) {
            'peitoral_maior', 'peitoral_menor' => 'Peitoral',
            'deltoide', 'deltoide_anterior', 'deltoide_lateral', 'deltoide_posterior', 'infraespinal', 'supraespinal' => 'Ombros',
            'biceps_braquial', 'braquial' => 'Bíceps',
            'triceps_braquial' => 'Tríceps',
            'braquiorradial', 'flexor_radial_carpo', 'flexor_ulnar_carpo', 'extensor_dedos', 'extensor_radial_curto_carpo', 'extensor_radial_longo_carpo', 'extensor_ulnar_carpo' => 'Antebraços',
            'latissimo_dorso', 'eretores_espinha', 'multifidos', 'quadrado_lombar' => 'Costas',
            'trapezio', 'trapezio_superior', 'trapezio_medio', 'trapezio_inferior' => 'Trapézio',
            'reto_abdominal', 'obliquo_externo', 'obliquo_interno', 'transverso_abdomen', 'serratil_anterior' => 'Abdômen',
            'esternocleidomastoideo' => 'Pescoço',
            'reto_femoral', 'vasto_lateral', 'vasto_medial', 'vasto_intermedio' => 'Quadríceps',
            'adutor_curto', 'adutor_longo', 'adutor_magno', 'gracil', 'pectineo' => 'Adutores',
            'iliopsoas', 'tensor_fascia_lata' => 'Quadril',
            'gluteo_maximo', 'gluteo_medio', 'gluteo_minimo' => 'Glúteos',
            'biceps_femoral', 'semimembranoso', 'semitendinoso' => 'Posteriores da coxa',
            'gastrocnemio', 'soleo' => 'Panturrilhas',
            'tibial_anterior' => 'Perna anterior',
            default => 'Não classificado',
        };
    }

    public static function resumir(array $catalogo, array $relacoes, array $execucoes): array
    {
        $porCodigo = [];
        $resumo = [];
        foreach (self::REGIOES as $regiao => [$nome, $codigos]) {
            $resumo[$regiao] = ['nome' => $nome, 'series' => 0, 'diretas' => 0, 'indiretas' => 0, 'equivalentes' => 0.0,
                'dias' => [], 'volumes' => []];
            foreach ($codigos as $codigo) {
                $porCodigo[$codigo] = $regiao;
            }
        }

        $porId = [];
        foreach ($catalogo as $musculo) {
            if (isset($porCodigo[$musculo['codigo']])) {
                $porId[$musculo['id']] = $porCodigo[$musculo['codigo']];
            }
        }
        $participacoes = self::maioresFatores($relacoes, $porId);
        foreach ($execucoes as $execucao) {
            $series = (int) $execucao['series'];
            $dia = AnaliseTreinoService::data((int)$execucao['fim'], 'Y-m-d');
            foreach ($participacoes[$execucao['exercicio_id']] ?? [] as $regiao => $fator) {
                $resumo[$regiao]['dias'][$dia] = true;
                if ($fator > 0 && $execucao['volume'] !== null) {
                    AnaliseTreinoService::somarVolume($resumo[$regiao]['volumes'], $execucao, $fator);
                }
                $resumo[$regiao]['series'] += $series;
                $resumo[$regiao]['equivalentes'] += $series * $fator;
                if ($fator === AnaliseTreinoService::FATORES['primario']) {
                    $resumo[$regiao]['diretas'] += $series;
                } elseif ($fator === AnaliseTreinoService::FATORES['secundario']) {
                    $resumo[$regiao]['indiretas'] += $series;
                }
            }
        }
        return $resumo;
    }

    public static function equivalentesPorGrupo(array $catalogo, array $relacoes, array $execucoes): array
    {
        $porId = [];
        $totais = [];
        foreach ($catalogo as $musculo) {
            $grupo = self::grupoDoCatalogo($musculo['codigo']);
            $porId[$musculo['id']] = $grupo;
            $totais[$grupo] = 0.0;
        }
        $participacoes = self::maioresFatores($relacoes, $porId);
        foreach ($execucoes as $execucao) {
            foreach ($participacoes[$execucao['exercicio_id']] ?? [] as $grupo => $fator) {
                $totais[$grupo] += (int)$execucao['series'] * $fator;
            }
        }
        ksort($totais);
        arsort($totais, SORT_NUMERIC);
        return $totais;
    }

    // Uma execução pode envolver várias porções. O maior papel vale uma vez em cada destino.
    private static function maioresFatores(array $relacoes, array $destinoPorMusculo): array
    {
        $participacoes = [];
        foreach ($relacoes as $relacao) {
            $destino = $destinoPorMusculo[$relacao['musculo_id']] ?? null;
            $fator = AnaliseTreinoService::FATORES[$relacao['papel']] ?? null;
            if ($destino !== null && $fator !== null) {
                $exercicio = $relacao['exercicio_id'];
                $participacoes[$exercicio][$destino] = max($fator, $participacoes[$exercicio][$destino] ?? 0.0);
            }
        }
        return $participacoes;
    }
}
