<?php

namespace BermaroZaehlung\Migrations;

use BermaroZaehlung\Models\Aufruf;
use BermaroZaehlung\Models\Tagessumme;
use Plenty\Modules\Plugin\DataBase\Contracts\Migrate;

/**
 * Legt beim ersten Bereitstellen die beiden eigenen Tabellen des Plugins an.
 */
class TabellenAnlegen
{
    /**
     * @param Migrate $migrate
     */
    public function run(Migrate $migrate)
    {
        $migrate->createTable(Aufruf::class);
        $migrate->createTable(Tagessumme::class);
    }
}
