<?php
namespace GU\XlsxGenerator;

/**
 * Fills {field_name} placeholders in an .xlsx. Excel keeps most cell text in
 * xl/sharedStrings.xml; some cells hold it inline in the sheet XML. Both are filled.
 * No REDCap code here, so it can be tested on its own.
 */
class XlsxFiller
{
    const PATTERN = '/\{([A-Za-z][A-Za-z0-9_]*)\}/';
    const X = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public static function fill(string $template, array $values, string $out): void
    {
        if (!copy($template, $out)) throw new \RuntimeException('Could not copy template');
        $zip = new \ZipArchive();
        if ($zip->open($out) !== true) throw new \RuntimeException('Template is not a valid .xlsx');
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) $names[] = $zip->getNameIndex($i);
        foreach ($names as $name) {
            if ($name !== 'xl/sharedStrings.xml' && !preg_match('#^xl/worksheets/[^/]+\.xml$#', $name)) continue;
            $zip->addFromString($name, self::fillXml($zip->getFromName($name), $values));
        }
        $zip->close();
    }

    /** Replace placeholders in shared strings (<si>) and inline strings (<is>). */
    public static function fillXml(string $xml, array $values): string
    {
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        if (!$dom->loadXML($xml, LIBXML_NONET)) throw new \RuntimeException('Bad workbook XML');
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('x', self::X);
        $sub = function (string $s) use ($values): string {
            return preg_replace_callback(self::PATTERN, function ($m) use ($values) {
                return array_key_exists($m[1], $values) ? str_replace("\r\n", "\n", (string) $values[$m[1]]) : $m[0];
            }, $s);
        };
        foreach ($xp->query('//x:si | //x:is') as $item) {
            $ts = [];
            foreach ($xp->query('./x:t | ./x:r/x:t', $item) as $t) $ts[] = $t;   // skips phonetic text
            if (!$ts) continue;
            $full = implode('', array_map(function ($t) { return $t->textContent; }, $ts));
            $total = preg_match_all(self::PATTERN, $full);
            if (!$total) continue;
            $inRuns = 0;
            foreach ($ts as $t) $inRuns += preg_match_all(self::PATTERN, $t->textContent);
            if ($inRuns === $total) {
                foreach ($ts as $t) self::setText($dom, $t, $sub($t->textContent));
            } else {
                self::setText($dom, $ts[0], $sub($full));
                for ($i = 1; $i < count($ts); $i++) self::setText($dom, $ts[$i], '');
            }
        }
        return $dom->saveXML();
    }

    private static function setText(\DOMDocument $dom, \DOMElement $t, string $s): void
    {
        while ($t->firstChild) $t->removeChild($t->firstChild);
        $t->appendChild($dom->createTextNode($s));            // escapes &, <, >
        $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
    }
}
