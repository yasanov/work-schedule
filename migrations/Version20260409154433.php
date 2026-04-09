<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260409154433 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create core domain tables for work schedule and seed initial admin, profession, department and shift types.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, full_name VARCHAR(255) NOT NULL, birthday DATE DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, profession_id UUID NOT NULL, department_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_88BDF3E9E7927C74 ON app_user (email)');
        $this->addSql('CREATE INDEX IDX_88BDF3E9FDEF8996 ON app_user (profession_id)');
        $this->addSql('CREATE INDEX IDX_88BDF3E9AE80F5DF ON app_user (department_id)');
        $this->addSql('CREATE TABLE audit_log (entity_type VARCHAR(128) NOT NULL, entity_id UUID NOT NULL, action VARCHAR(64) NOT NULL, before_data JSON DEFAULT NULL, after_data JSON DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, actor_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_F6E1C0F510DAF24A ON audit_log (actor_id)');
        $this->addSql('CREATE TABLE department (name VARCHAR(255) NOT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CD1DE18A5E237E06 ON department (name)');
        $this->addSql('CREATE TABLE profession (name VARCHAR(255) NOT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BA930D695E237E06 ON profession (name)');
        $this->addSql('CREATE TABLE recurring_shift (start_time TIME(0) WITHOUT TIME ZONE NOT NULL, end_time TIME(0) WITHOUT TIME ZONE NOT NULL, timezone VARCHAR(64) NOT NULL, rrule TEXT NOT NULL, ex_dates JSON NOT NULL, comment TEXT DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, shift_type_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_CF14F61AA81DB0EA ON recurring_shift (shift_type_id)');
        $this->addSql('CREATE TABLE recurring_shift_user (recurring_shift_id UUID NOT NULL, user_id UUID NOT NULL, PRIMARY KEY (recurring_shift_id, user_id))');
        $this->addSql('CREATE INDEX IDX_EA6A0272FCC711F ON recurring_shift_user (recurring_shift_id)');
        $this->addSql('CREATE INDEX IDX_EA6A027A76ED395 ON recurring_shift_user (user_id)');
        $this->addSql('CREATE TABLE shift (start_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, end_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, comment TEXT DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, shift_type_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_A50B3B45A81DB0EA ON shift (shift_type_id)');
        $this->addSql('CREATE TABLE shift_user (shift_id UUID NOT NULL, user_id UUID NOT NULL, PRIMARY KEY (shift_id, user_id))');
        $this->addSql('CREATE INDEX IDX_B8AAA986BB70BC0E ON shift_user (shift_id)');
        $this->addSql('CREATE INDEX IDX_B8AAA986A76ED395 ON shift_user (user_id)');
        $this->addSql('CREATE TABLE shift_type (name VARCHAR(255) NOT NULL, duration_minutes INT NOT NULL, color VARCHAR(32) DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B9E728E65E237E06 ON shift_type (name)');
        $this->addSql('CREATE TABLE vacation (start_date DATE NOT NULL, end_date DATE NOT NULL, ex_dates JSON NOT NULL, comment TEXT DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE vacation_user (vacation_id UUID NOT NULL, user_id UUID NOT NULL, PRIMARY KEY (vacation_id, user_id))');
        $this->addSql('CREATE INDEX IDX_6AFE70EB54DD8D72 ON vacation_user (vacation_id)');
        $this->addSql('CREATE INDEX IDX_6AFE70EBA76ED395 ON vacation_user (user_id)');
        $this->addSql('ALTER TABLE app_user ADD CONSTRAINT FK_88BDF3E9FDEF8996 FOREIGN KEY (profession_id) REFERENCES profession (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE app_user ADD CONSTRAINT FK_88BDF3E9AE80F5DF FOREIGN KEY (department_id) REFERENCES department (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F510DAF24A FOREIGN KEY (actor_id) REFERENCES app_user (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE recurring_shift ADD CONSTRAINT FK_CF14F61AA81DB0EA FOREIGN KEY (shift_type_id) REFERENCES shift_type (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE recurring_shift_user ADD CONSTRAINT FK_EA6A0272FCC711F FOREIGN KEY (recurring_shift_id) REFERENCES recurring_shift (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recurring_shift_user ADD CONSTRAINT FK_EA6A027A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shift ADD CONSTRAINT FK_A50B3B45A81DB0EA FOREIGN KEY (shift_type_id) REFERENCES shift_type (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE shift_user ADD CONSTRAINT FK_B8AAA986BB70BC0E FOREIGN KEY (shift_id) REFERENCES shift (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shift_user ADD CONSTRAINT FK_B8AAA986A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vacation_user ADD CONSTRAINT FK_6AFE70EB54DD8D72 FOREIGN KEY (vacation_id) REFERENCES vacation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vacation_user ADD CONSTRAINT FK_6AFE70EBA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql("INSERT INTO profession (id, name, is_active, created_at, updated_at) VALUES ('01961a25-f4d9-7d57-ae58-2bb0c5a40001', 'Администратор', true, '2026-04-09 00:00:00', '2026-04-09 00:00:00')");
        $this->addSql("INSERT INTO department (id, name, is_active, created_at, updated_at) VALUES ('01961a25-f4d9-7d57-ae58-2bb0c5a40002', 'Администрация', true, '2026-04-09 00:00:00', '2026-04-09 00:00:00')");
        $this->addSql("INSERT INTO shift_type (id, name, duration_minutes, color, is_active, created_at, updated_at) VALUES ('01961a25-f4d9-7d57-ae58-2bb0c5a40003', '8 часов', 480, '#2563eb', true, '2026-04-09 00:00:00', '2026-04-09 00:00:00')");
        $this->addSql("INSERT INTO shift_type (id, name, duration_minutes, color, is_active, created_at, updated_at) VALUES ('01961a25-f4d9-7d57-ae58-2bb0c5a40004', '12 часов', 720, '#16a34a', true, '2026-04-09 00:00:00', '2026-04-09 00:00:00')");
        $this->addSql("INSERT INTO shift_type (id, name, duration_minutes, color, is_active, created_at, updated_at) VALUES ('01961a25-f4d9-7d57-ae58-2bb0c5a40005', '24 часа', 1440, '#ea580c', true, '2026-04-09 00:00:00', '2026-04-09 00:00:00')");
        $this->addSql(<<<'SQL'
            INSERT INTO app_user (
                id,
                email,
                roles,
                password,
                full_name,
                birthday,
                is_active,
                created_at,
                updated_at,
                profession_id,
                department_id
            ) VALUES (
                '01961a25-f4d9-7d57-ae58-2bb0c5a40006',
                'admin@example.com',
                '["ROLE_ADMIN"]',
                '$2y$10$cIeQwO8dSRMf2tm5WkPupurMyJmBoPc4OUDIYCa2WMF5eGLne2xbu',
                'Администратор',
                NULL,
                true,
                '2026-04-09 00:00:00',
                '2026-04-09 00:00:00',
                '01961a25-f4d9-7d57-ae58-2bb0c5a40001',
                '01961a25-f4d9-7d57-ae58-2bb0c5a40002'
            )
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE app_user DROP CONSTRAINT FK_88BDF3E9FDEF8996');
        $this->addSql('ALTER TABLE app_user DROP CONSTRAINT FK_88BDF3E9AE80F5DF');
        $this->addSql('ALTER TABLE audit_log DROP CONSTRAINT FK_F6E1C0F510DAF24A');
        $this->addSql('ALTER TABLE recurring_shift DROP CONSTRAINT FK_CF14F61AA81DB0EA');
        $this->addSql('ALTER TABLE recurring_shift_user DROP CONSTRAINT FK_EA6A0272FCC711F');
        $this->addSql('ALTER TABLE recurring_shift_user DROP CONSTRAINT FK_EA6A027A76ED395');
        $this->addSql('ALTER TABLE shift DROP CONSTRAINT FK_A50B3B45A81DB0EA');
        $this->addSql('ALTER TABLE shift_user DROP CONSTRAINT FK_B8AAA986BB70BC0E');
        $this->addSql('ALTER TABLE shift_user DROP CONSTRAINT FK_B8AAA986A76ED395');
        $this->addSql('ALTER TABLE vacation_user DROP CONSTRAINT FK_6AFE70EB54DD8D72');
        $this->addSql('ALTER TABLE vacation_user DROP CONSTRAINT FK_6AFE70EBA76ED395');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE department');
        $this->addSql('DROP TABLE profession');
        $this->addSql('DROP TABLE recurring_shift');
        $this->addSql('DROP TABLE recurring_shift_user');
        $this->addSql('DROP TABLE shift');
        $this->addSql('DROP TABLE shift_user');
        $this->addSql('DROP TABLE shift_type');
        $this->addSql('DROP TABLE vacation');
        $this->addSql('DROP TABLE vacation_user');
    }
}
