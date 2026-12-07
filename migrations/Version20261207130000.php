<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Añade el tipo de registro (alergia, intolerancia, medicación u observación) a la tabla de alergias.
 */
final class Version20261207130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade la columna tipo a la tabla alergias.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE alergias ADD tipo VARCHAR(50) DEFAULT NULL');
        $this->addSql("UPDATE alergias SET tipo = 'alergia' WHERE tipo IS NULL");
        $this->addSql('ALTER TABLE alergias MODIFY tipo VARCHAR(50) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE alergias DROP tipo');
    }
}
