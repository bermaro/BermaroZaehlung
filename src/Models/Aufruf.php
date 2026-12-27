<?php

namespace BermaroZaehlung\Models;

use Plenty\Modules\Plugin\DataBase\Contracts\Model;

/**
 * Ein gezählter Seitenaufruf. Lebt höchstens bis zur nächtlichen Zusammenfassung.
 * Bewusst ohne Uhrzeit, IP-Adresse, Browser, Herkunft oder Kundennummer.
 *
 * @property int    $id
 * @property int    $plentyId
 * @property string $datum
 * @property string $seite
 */
class Aufruf extends Model
{
    /** @var int Laufende Nummer, wird von der Datenbank vergeben */
    public $id = 0;

    /** @var int Plenty-ID des Shops, damit sich die Zahlen mehrerer Shops nicht mischen */
    public $plentyId = 0;

    /** @var string Datum im Format JJJJ-MM-TT */
    public $datum = '';

    /** @var string Seitenart, z. B. "produktseite" */
    public $seite = '';

    /**
     * @return string
     */
    public function getTableName(): string
    {
        return 'BermaroZaehlung::Aufruf';
    }
}
