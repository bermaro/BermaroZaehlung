<?php

namespace BermaroZaehlung\Models;

use Plenty\Modules\Plugin\DataBase\Contracts\Model;

/**
 * Summe eines Tages für eine Seitenart in einem Shop. Nur diese Zahlen bleiben dauerhaft gespeichert.
 *
 * @property int    $id
 * @property int    $plentyId
 * @property string $datum
 * @property string $seite
 * @property int    $anzahl
 */
class Tagessumme extends Model
{
    /** @var int Laufende Nummer, wird von der Datenbank vergeben */
    public $id = 0;

    /** @var int Plenty-ID des Shops, damit sich die Zahlen mehrerer Shops nicht mischen */
    public $plentyId = 0;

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
