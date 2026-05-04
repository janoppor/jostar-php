<?php
/*

Noch nicht ganz klar, ob wir damit arbeiten oder einfach weiter mit max machen. Nachteil ist, dass wenn man die größte ID löscht, 
dass diese dann neu vergeben wird.

*/

namespace Jostar\Php\Model;

use Jostar\Php\DB\Model;

class DbMetadata extends Model {
    protected static string $table = 'db_metadata';
}