<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Añade la descripción de la siesta y el estado de ánimo al registro diario.
 */
final class Version20261207140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade las columnas siesta y animo a la tabla registro_diario.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE registro_diario ADD siesta LONGTEXT DEFAULT NULL, ADD animo VARCHAR(20) DEFAULT NULL');
        $this->addSql("UPDATE registro_diario SET animo = 'contento' WHERE animo IS NULL");
        $this->addSql('ALTER TABLE registro_diario MODIFY animo VARCHAR(20) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE registro_diario DROP siesta, DROP animo');
    }
}
