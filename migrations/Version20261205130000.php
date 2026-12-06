<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migración baseline: crea el esquema completo de la aplicación.
 *
 * Sustituye al historial incremental anterior (cuyos ficheros ya no existen) y se
 * generó a partir de `doctrine:schema:create --dump-sql` con el mapeo actual de
 * entidades, incluidas las tablas de menús con alérgenos, chat privado y notificaciones.
 */
final class Version20261205130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Baseline: esquema completo de la base de datos (menús, chat y notificaciones incluidos).';
    }

    public function up(Schema $schema): void
    {
        // --- Tablas ---
        $this->addSql('CREATE TABLE usuarios (id INT AUTO_INCREMENT NOT NULL, contrasenya VARCHAR(255) NOT NULL, correo_electronico VARCHAR(255) NOT NULL, rol VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_EF687F2AE7A59DA (correo_electronico), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE administracion (nombre VARCHAR(255) NOT NULL, apellidos VARCHAR(255) NOT NULL, id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE administrador (nombre VARCHAR(255) NOT NULL, apellidos VARCHAR(255) NOT NULL, id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tutor_legal (nombre VARCHAR(255) NOT NULL, apellidos VARCHAR(255) NOT NULL, id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE aula (id INT AUTO_INCREMENT NOT NULL, aula_nombre VARCHAR(255) NOT NULL, capacidad_maxima INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE profesor (nombre VARCHAR(255) NOT NULL, apellidos VARCHAR(255) NOT NULL, imparte_id INT NOT NULL, id INT NOT NULL, INDEX IDX_5B7406D93D850628 (imparte_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE alumnos (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(255) NOT NULL, apellidos VARCHAR(255) NOT NULL, fecha_nacimiento DATE NOT NULL, activo TINYINT NOT NULL, aula_codigo_id INT NOT NULL, tutor_legal_codigo_id INT NOT NULL, INDEX IDX_5EC5A6AB7EDF0483 (aula_codigo_id), INDEX IDX_5EC5A6ABD93240F4 (tutor_legal_codigo_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE telefonos (id INT AUTO_INCREMENT NOT NULL, telefono VARCHAR(24) NOT NULL, usuario_id INT NOT NULL, INDEX IDX_DB7544ACDB38439E (usuario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, menu VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE alergenos (id INT AUTO_INCREMENT NOT NULL, alergeno VARCHAR(50) NOT NULL, menu_id INT NOT NULL, INDEX IDX_FBFBE69DCCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE alergias (id INT AUTO_INCREMENT NOT NULL, alergia VARCHAR(255) DEFAULT NULL, alumno_id INT NOT NULL, INDEX IDX_BA4331EEFC28E5EE (alumno_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE necesidades_apoyo_ed (id INT AUTO_INCREMENT NOT NULL, necesidad_apoyo VARCHAR(255) NOT NULL, alumno_id INT NOT NULL, INDEX IDX_7324E93AFC28E5EE (alumno_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE registro_diario (id INT AUTO_INCREMENT NOT NULL, fecha DATE NOT NULL, comida VARCHAR(255) DEFAULT NULL, alumno_id INT NOT NULL, INDEX IDX_97F70A04FC28E5EE (alumno_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE incidencias (id INT AUTO_INCREMENT NOT NULL, incidencia VARCHAR(255) DEFAULT NULL, registro_diario_id INT NOT NULL, INDEX IDX_FFC7C672B87EE24E (registro_diario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE comida (id INT AUTO_INCREMENT NOT NULL, fecha DATE NOT NULL, alumno_id INT NOT NULL, menu_id INT NOT NULL, INDEX IDX_91AE1CD7FC28E5EE (alumno_id), INDEX IDX_91AE1CD7CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE altas (id INT AUTO_INCREMENT NOT NULL, fecha_alta DATE NOT NULL, estado VARCHAR(255) NOT NULL, id_admin_id INT NOT NULL, alumno_id INT NOT NULL, INDEX IDX_F5925BB734F06E85 (id_admin_id), INDEX IDX_F5925BB7FC28E5EE (alumno_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE bajas (id INT AUTO_INCREMENT NOT NULL, fecha_baja DATE NOT NULL, estado VARCHAR(255) NOT NULL, id_admin_id INT NOT NULL, alumno_id INT NOT NULL, INDEX IDX_56E077C034F06E85 (id_admin_id), INDEX IDX_56E077C0FC28E5EE (alumno_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE eventos (id INT AUTO_INCREMENT NOT NULL, titulo VARCHAR(255) NOT NULL, descripcion LONGTEXT DEFAULT NULL, inicio DATETIME NOT NULL, fin DATETIME NOT NULL, todo_el_dia TINYINT NOT NULL, tipo VARCHAR(50) NOT NULL, lugar VARCHAR(255) DEFAULT NULL, fecha_creacion DATETIME NOT NULL, aula_id INT DEFAULT NULL, creador_id INT DEFAULT NULL, INDEX IDX_6B23BD8FAD1A1255 (aula_id), INDEX IDX_6B23BD8F62F40C3D (creador_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE recuperacion_contrasenya (id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, fecha_solicitud DATETIME NOT NULL, fecha_expiracion DATETIME NOT NULL, usado TINYINT NOT NULL, usuario_id INT NOT NULL, UNIQUE INDEX UNIQ_A024310BB3BC57DA (token_hash), INDEX IDX_A024310BDB38439E (usuario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE chat (id INT AUTO_INCREMENT NOT NULL, mensaje LONGTEXT NOT NULL, fecha_envio DATETIME NOT NULL, leida TINYINT NOT NULL, remitente_id INT NOT NULL, destinatario_id INT NOT NULL, INDEX IDX_659DF2AA1C3E945F (remitente_id), INDEX IDX_659DF2AAB564FBC1 (destinatario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE notificacion (id INT AUTO_INCREMENT NOT NULL, tipo VARCHAR(50) NOT NULL, titulo VARCHAR(255) NOT NULL, mensaje LONGTEXT NOT NULL, leida TINYINT NOT NULL, referencia VARCHAR(100) DEFAULT NULL, fecha_creacion DATETIME NOT NULL, destinatario_id INT NOT NULL, INDEX IDX_729A19ECB564FBC1 (destinatario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tutor_legal_profesor (tutor_legal_id INT NOT NULL, profesor_id INT NOT NULL, INDEX IDX_1DCC99FF390D6A49 (tutor_legal_id), INDEX IDX_1DCC99FFE52BD977 (profesor_id), PRIMARY KEY (tutor_legal_id, profesor_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        // --- Claves foráneas ---
        $this->addSql('ALTER TABLE administracion ADD CONSTRAINT FK_5213623EBF396750 FOREIGN KEY (id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE administrador ADD CONSTRAINT FK_44F9A521BF396750 FOREIGN KEY (id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_legal ADD CONSTRAINT FK_32F7B2E2BF396750 FOREIGN KEY (id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE profesor ADD CONSTRAINT FK_5B7406D93D850628 FOREIGN KEY (imparte_id) REFERENCES aula (id)');
        $this->addSql('ALTER TABLE profesor ADD CONSTRAINT FK_5B7406D9BF396750 FOREIGN KEY (id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE alumnos ADD CONSTRAINT FK_5EC5A6AB7EDF0483 FOREIGN KEY (aula_codigo_id) REFERENCES aula (id)');
        $this->addSql('ALTER TABLE alumnos ADD CONSTRAINT FK_5EC5A6ABD93240F4 FOREIGN KEY (tutor_legal_codigo_id) REFERENCES tutor_legal (id)');
        $this->addSql('ALTER TABLE telefonos ADD CONSTRAINT FK_DB7544ACDB38439E FOREIGN KEY (usuario_id) REFERENCES usuarios (id)');
        $this->addSql('ALTER TABLE alergenos ADD CONSTRAINT FK_FBFBE69DCCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE alergias ADD CONSTRAINT FK_BA4331EEFC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE necesidades_apoyo_ed ADD CONSTRAINT FK_7324E93AFC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE registro_diario ADD CONSTRAINT FK_97F70A04FC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE incidencias ADD CONSTRAINT FK_FFC7C672B87EE24E FOREIGN KEY (registro_diario_id) REFERENCES registro_diario (id)');
        $this->addSql('ALTER TABLE comida ADD CONSTRAINT FK_91AE1CD7FC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE comida ADD CONSTRAINT FK_91AE1CD7CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE altas ADD CONSTRAINT FK_F5925BB734F06E85 FOREIGN KEY (id_admin_id) REFERENCES administracion (id)');
        $this->addSql('ALTER TABLE altas ADD CONSTRAINT FK_F5925BB7FC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE bajas ADD CONSTRAINT FK_56E077C034F06E85 FOREIGN KEY (id_admin_id) REFERENCES administracion (id)');
        $this->addSql('ALTER TABLE bajas ADD CONSTRAINT FK_56E077C0FC28E5EE FOREIGN KEY (alumno_id) REFERENCES alumnos (id)');
        $this->addSql('ALTER TABLE eventos ADD CONSTRAINT FK_6B23BD8FAD1A1255 FOREIGN KEY (aula_id) REFERENCES aula (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE eventos ADD CONSTRAINT FK_6B23BD8F62F40C3D FOREIGN KEY (creador_id) REFERENCES usuarios (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE recuperacion_contrasenya ADD CONSTRAINT FK_A024310BDB38439E FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE chat ADD CONSTRAINT FK_659DF2AA1C3E945F FOREIGN KEY (remitente_id) REFERENCES usuarios (id)');
        $this->addSql('ALTER TABLE chat ADD CONSTRAINT FK_659DF2AAB564FBC1 FOREIGN KEY (destinatario_id) REFERENCES usuarios (id)');
        $this->addSql('ALTER TABLE notificacion ADD CONSTRAINT FK_729A19ECB564FBC1 FOREIGN KEY (destinatario_id) REFERENCES usuarios (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_legal_profesor ADD CONSTRAINT FK_1DCC99FF390D6A49 FOREIGN KEY (tutor_legal_id) REFERENCES tutor_legal (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tutor_legal_profesor ADD CONSTRAINT FK_1DCC99FFE52BD977 FOREIGN KEY (profesor_id) REFERENCES profesor (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('SET FOREIGN_KEY_CHECKS=0');
        foreach ([
            'tutor_legal_profesor',
            'notificacion',
            'chat',
            'incidencias',
            'comida',
            'alergenos',
            'alergias',
            'necesidades_apoyo_ed',
            'registro_diario',
            'altas',
            'bajas',
            'eventos',
            'telefonos',
            'alumnos',
            'profesor',
            'administrador',
            'administracion',
            'tutor_legal',
            'recuperacion_contrasenya',
            'menu',
            'aula',
            'usuarios',
            'messenger_messages',
        ] as $tabla) {
            $this->addSql(sprintf('DROP TABLE IF EXISTS %s', $tabla));
        }
        $this->addSql('SET FOREIGN_KEY_CHECKS=1');
    }
}
