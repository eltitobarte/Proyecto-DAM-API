<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Los identificadores de usuario se asignan ahora de forma aleatoria desde la
 * entidad (ver App\Entity\Usuarios), por lo que la columna deja de ser
 * AUTO_INCREMENT para que Doctrine pueda usar el generador "assigned".
 */
final class Version20261207150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Elimina AUTO_INCREMENT de usuarios.id: los ids se asignan de forma no consecutiva.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE usuarios MODIFY id INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE usuarios MODIFY id INT AUTO_INCREMENT NOT NULL');
    }
}
