
-- Catálogo compartilhado de alimentos do MOVI+
-- Fonte: TACO, 4ª edição, NEPA/UNICAMP, 2011.
-- Valores nutricionais por 100 gramas.

INSERT INTO alimento (
    nome,
    categoria,
    calorias_100g,
    proteinas_100g,
    carboidratos_100g,
    gorduras_100g,
    fibras_100g,
    fonte_dados,
    ativo,
    usuario_id
)

SELECT
    dados.nome,
    dados.categoria,
    dados.calorias,
    dados.proteinas,
    dados.carboidratos,
    dados.gorduras,
    dados.fibras,
    'TACO - NEPA/UNICAMP, 4a ed., 2011',
    1,
    NULL

FROM (
    SELECT
        'Arroz branco tipo 1 cozido' AS nome,
        'Cereais' AS categoria,
        128 AS calorias,
        2.5 AS proteinas,
        28.1 AS carboidratos,
        0.2 AS gorduras,
        1.6 AS fibras

    UNION ALL
    SELECT 'Arroz integral cozido', 'Cereais',
           124, 2.6, 25.8, 1.0, 2.7

    UNION ALL
    SELECT 'Aveia em flocos crua', 'Cereais',
           394, 13.9, 66.6, 8.5, 9.1

    UNION ALL
    SELECT 'Pão francês', 'Panificados',
           300, 8.0, 58.6, 3.1, 2.3

    UNION ALL
    SELECT 'Feijão carioca cozido', 'Leguminosas',
           76, 4.8, 13.6, 0.5, 8.5

    UNION ALL
    SELECT 'Lentilha cozida', 'Leguminosas',
           93, 6.3, 16.3, 0.5, 7.9

    UNION ALL
    SELECT 'Banana-prata crua', 'Frutas',
           98, 1.3, 26.0, 0.1, 2.0

    UNION ALL
    SELECT 'Abacaxi cru', 'Frutas',
           48, 0.9, 12.3, 0.1, 1.0

    UNION ALL
    SELECT 'Peito de frango sem pele grelhado', 'Carnes',
           159, 32.0, 0.0, 2.5, NULL

    UNION ALL
    SELECT 'Ovo de galinha inteiro cozido', 'Ovos',
           146, 13.3, 0.6, 9.5, NULL

    UNION ALL
    SELECT 'Batata-doce cozida', 'Tubérculos',
           77, 0.6, 18.4, 0.1, 2.2

    UNION ALL
    SELECT 'Mandioca cozida', 'Tubérculos',
           125, 0.6, 30.1, 0.3, 1.6

    UNION ALL
    SELECT 'Alface crespa crua', 'Verduras',
           11, 1.3, 1.7, 0.2, 1.8

    UNION ALL
    SELECT 'Brócolis cozido', 'Verduras',
           25, 2.1, 4.4, 0.5, 3.4

    UNION ALL
    SELECT 'Cenoura cozida', 'Legumes',
           30, 0.8, 6.7, 0.2, 2.6

    UNION ALL
    SELECT 'Tomate com sementes cru', 'Legumes',
           15, 1.1, 3.1, 0.2, 1.2

    UNION ALL
    SELECT 'Laranja-pera crua', 'Frutas',
           37, 1.0, 8.9, 0.1, 0.8

    UNION ALL
    SELECT 'Mamão formosa cru', 'Frutas',
           45, 0.8, 11.6, 0.1, 1.8

    UNION ALL
    SELECT 'Manga palmer crua', 'Frutas',
           72, 0.4, 19.4, 0.2, 1.6

    UNION ALL
    SELECT 'Morango cru', 'Frutas',
           30, 0.9, 6.8, 0.3, 1.7

    UNION ALL
    SELECT 'Patinho bovino sem gordura grelhado', 'Carnes',
           219, 35.9, 0.0, 7.3, NULL

    UNION ALL
    SELECT 'Coxa de frango sem pele cozida', 'Carnes',
           167, 26.9, 0.0, 5.8, NULL

    UNION ALL
    SELECT 'Iogurte natural', 'Laticínios',
           51, 4.1, 1.9, 3.0, NULL

    UNION ALL
    SELECT 'Queijo minas frescal', 'Laticínios',
           264, 17.4, 3.2, 20.2, NULL

    UNION ALL
    SELECT 'Queijo muçarela', 'Laticínios',
           330, 22.6, 3.0, 25.2, NULL

) AS dados

WHERE NOT EXISTS (
    SELECT 1
    FROM alimento a
    WHERE a.nome = dados.nome
      AND a.usuario_id IS NULL
);
