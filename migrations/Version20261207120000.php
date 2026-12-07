<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Añade los campos de tarjeta sanitaria y teléfono del pediatra a la tabla de alumnos.
 */
final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade las columnas tarjeta_sanitaria y telefono_pediatra a la tabla alumnos.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE alumnos ADD tarjeta_sanitaria INT DEFAULT NULL, ADD telefono_pediatra VARCHAR(24) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE alumnos DROP tarjeta_sanitaria, DROP telefono_pediatra');
    }
}
