<?php
/**
 * Funções auxiliares comuns ao Dashboard.
 * Mantém o código limpo e reutilizável.
 */

/**
 * Formata um número como moeda BRL.
 */
function formatBRL($value) {
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

/**
 * Calcula o CAC sugerido com base no preço do produto e ROI desejado.
 * Fórmula: CAC = (Preço * 1) / ROI_alvo
 *   - ROI_alvo é um múltiplo (ex.: 5x → 5)
 */
function calcularCAC($precoProduto, $roiAlvo) {
    if ($roiAlvo <= 0) return 0;
    return $precoProduto / $roiAlvo;
}

/**
 * Converte um número decimal para string com duas casas decimais.
 */
function toDecimal($num) {
    return number_format((float)$num, 2, '.', '');
}

/**
 * Retorna o nome da semana em formato "S1", "S2", ...
 */
function nomeSemana($indice) {
    $map = [0 => 'S1', 1 => 'S2', 2 => 'S3', 3 => 'S4', 4 => 'Restante'];
    return $map[$indice] ?? 'S?';
}
?>
