<?php

namespace BermaroZaehlung\Models;

use Plenty\Modules\Plugin\DataBase\Contracts\Model;

/**
 * Summe eines Tages für eine Seitenart. Nur diese Zahlen bleiben dauerhaft gespeichert.
 *
 * @property int    $id
 * @property string $datum
 * @property string $seite
 * @property int    $anzahl
 */
class Tagessumme extends Model
{
    /** @var int Laufende Nummer, wird von der Datenbank vergeben */
    public $id = 0;

    /** @var string Datum im Format JJJJ-MM-TT */
    public $datum = '';

    /** @var string Seitenart, z. B. "produktseite" */
    public $seite = '';

    /** @var int Anzahl der Aufrufe */
    public $anzahl = 0;

    /**
     * @return string
     */
    public function getTableName(): string
    {
        return 'BermaroZaehlung::Tagessumme';
    }
}
