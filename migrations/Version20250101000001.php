<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250101000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema: summits, registrations, users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL,
            email VARCHAR(180) NOT NULL,
            roles JSON NOT NULL,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) DEFAULT NULL,
            UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE summits (
            id INT AUTO_INCREMENT NOT NULL,
            title VARCHAR(255) NOT NULL,
            city VARCHAR(100) NOT NULL,
            location VARCHAR(255) NOT NULL,
            event_date DATE NOT NULL,
            capacity INT NOT NULL,
            description LONGTEXT DEFAULT NULL,
            address VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE registrations (
            id INT AUTO_INCREMENT NOT NULL,
            summit_id INT NOT NULL,
            title VARCHAR(20) DEFAULT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            company VARCHAR(255) DEFAULT NULL,
            job_title VARCHAR(100) DEFAULT NULL,
            meal_preference VARCHAR(20) NOT NULL DEFAULT \'standard\',
            dietary_notes LONGTEXT DEFAULT NULL,
            special_requirements LONGTEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT \'confirmed\',
            ticket_number VARCHAR(50) NOT NULL,
            registered_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            newsletter_consent TINYINT(1) NOT NULL DEFAULT 0,
            data_protection_consent TINYINT(1) NOT NULL DEFAULT 0,
            UNIQUE INDEX UNIQ_registrations_ticket (ticket_number),
            INDEX IDX_registrations_summit (summit_id),
            INDEX IDX_registrations_email (email),
            PRIMARY KEY(id),
            CONSTRAINT FK_registrations_summit FOREIGN KEY (summit_id) REFERENCES summits (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS registrations');
        $this->addSql('DROP TABLE IF EXISTS summits');
        $this->addSql('DROP TABLE IF EXISTS users');
    }
}
