<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Búsqueda del catálogo de la tienda: tolerante a tildes, mayúsculas, "×" vs "x",
 * espacios de más, orden de las palabras y plurales simples. No usa LIKE ni depende de
 * la collation de la base: el texto se normaliza acá, con la misma función, tanto del
 * lado del término como del de cada producto.
 *
 * Puerto de la clase homónima de Chisperío, adaptada a los nombres en inglés de este
 * proyecto (title/description/categories en vez de titulo/descripcion/categorias).
 *
 * Reglas:
 *  - Normalizar = minúsculas, sin diacríticos (la "ñ" queda "n"), "×" → "x", todo lo que
 *    no sea letra/número pasa a espacio y los espacios se colapsan.
 *  - El término se divide en palabras; se ignoran las de 1 letra. Un ítem coincide si
 *    TODAS las palabras aparecen, en cualquier orden y repartidas entre los campos.
 *  - Cada palabra pierde una "s" final (plural simple) y se compara por PREFIJO de las
 *    palabras del texto: "chispa fria" encuentra "Chispas Frías". Sin fuzzy matching.
 *  - Alternativa: el término pegado sin espacios se busca dentro del texto también sin
 *    espacios, así "lanzachispas" encuentra "Lanza Chispas" y al revés.
 *
 * Relevancia: cada ítem recibe el primer NIVEL en el que ya coincide (niveles acumulativos):
 *  0 = título · 1 = título + categoría · 2 = título + categoría + descripción.
 *
 * OJO — escala: esto filtra EN MEMORIA. El controlador trae id/título/categoría/descripción
 * de todos los candidatos (ya filtrados por categoría, activos, etc.) y los recorre en PHP.
 * Es razonable para un catálogo chico/mediano (cientos de productos). Si el catálogo crece
 * mucho más hay que revisarlo (columna de texto normalizado e índice, o un buscador
 * dedicado) para no cargar y recorrer todo en cada búsqueda.
 */
final class BusquedaNormalizada
{
    public const NIVEL_TITULO = 0;

    public const NIVEL_CATEGORIA = 1;

    public const NIVEL_DESCRIPCION = 2;

    /** El fallback "sin espacios" solo se usa con términos de al menos esta cantidad de letras. */
    private const MIN_LARGO_SIN_ESPACIOS = 4;

    /** Minúsculas, sin tildes, "×" → "x", solo [a-z0-9] separados por un único espacio. */
    public static function normalizar(?string $texto): string
    {
        if ($texto === null || $texto === '') {
            return '';
        }

        $texto = str_replace(['×', "\u{00A0}"], ['x', ' '], mb_strtolower($texto, 'UTF-8'));
        $texto = Str::ascii($texto);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $texto));
    }

    /** La descripción es HTML del editor: se quitan las etiquetas (a espacio) y se decodifican las entidades. */
    public static function textoDeHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return html_entity_decode(preg_replace('/<[^>]*>/', ' ', $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Palabras del término ya normalizadas, sin las de 1 letra y sin la "s" final.
     * Vacío = no hay nada que buscar (el controlador no filtra).
     *
     * @return list<string>
     */
    public static function palabras(?string $termino): array
    {
        $palabras = [];

        foreach (explode(' ', self::normalizar($termino)) as $palabra) {
            if (strlen($palabra) < 2) {
                continue;
            }
            if (strlen($palabra) > 3 && str_ends_with($palabra, 's')) {
                $palabra = substr($palabra, 0, -1);
            }
            $palabras[] = $palabra;
        }

        return $palabras;
    }

    /**
     * @param  list<string>  $palabras  salida de palabras(), no vacía
     * @param  string  $textoNormalizado  salida de normalizar()
     */
    public static function coincide(array $palabras, string $textoNormalizado): bool
    {
        if ($palabras === [] || $textoNormalizado === '') {
            return false;
        }

        $tokens = explode(' ', $textoNormalizado);

        $todasPorPrefijo = true;
        foreach ($palabras as $palabra) {
            $encontrada = false;
            foreach ($tokens as $token) {
                if (str_starts_with($token, $palabra)) {
                    $encontrada = true;
                    break;
                }
            }
            if (! $encontrada) {
                $todasPorPrefijo = false;
                break;
            }
        }

        if ($todasPorPrefijo) {
            return true;
        }

        $pegado = implode('', $palabras);

        return strlen($pegado) >= self::MIN_LARGO_SIN_ESPACIOS
            && str_contains(str_replace(' ', '', $textoNormalizado), $pegado);
    }

    /**
     * Ítems que coinciden con el término y el nivel de relevancia de cada uno.
     * `null` = el término no tiene palabras útiles (no hay búsqueda que aplicar);
     * `[]` = hay búsqueda y nada coincide.
     *
     * @param  iterable<array{id: int, title: ?string, categories?: list<string>, description?: ?string}>  $items
     * @return array<int, int>|null  id => nivel (0, 1 o 2)
     */
    public static function rankear(?string $termino, iterable $items): ?array
    {
        $palabras = self::palabras($termino);

        if ($palabras === []) {
            return null;
        }

        $ranking = [];

        foreach ($items as $item) {
            $titulo = self::normalizar($item['title'] ?? '');
            $conCategoria = trim($titulo.' '.self::normalizar(implode(' ', $item['categories'] ?? [])));
            $conDescripcion = trim($conCategoria.' '.self::normalizar(self::textoDeHtml($item['description'] ?? null)));

            if (self::coincide($palabras, $titulo)) {
                $ranking[(int) $item['id']] = self::NIVEL_TITULO;
            } elseif (self::coincide($palabras, $conCategoria)) {
                $ranking[(int) $item['id']] = self::NIVEL_CATEGORIA;
            } elseif (self::coincide($palabras, $conDescripcion)) {
                $ranking[(int) $item['id']] = self::NIVEL_DESCRIPCION;
            }
        }

        return $ranking;
    }
}
