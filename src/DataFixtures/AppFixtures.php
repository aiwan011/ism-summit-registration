<?php

namespace App\DataFixtures;

use App\Entity\Registration;
use App\Entity\Summit;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        // ─── Admin User ───────────────────────────────────────────────
        $admin = new User();
        $admin->setEmail('admin@ism.de');
        $admin->setName('ISM Admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        // ─── Summits ──────────────────────────────────────────────────
        $summitHH = new Summit();
        $summitHH->setTitle('ISM Data Science Summit 2025 – Hamburg');
        $summitHH->setCity('Hamburg');
        $summitHH->setLocation('ISM Hamburg Campus');
        $summitHH->setAddress('Adolphsplatz 1, 20457 Hamburg');
        $summitHH->setEventDate(new \DateTime('2025-09-15'));
        $summitHH->setCapacity(150);
        $summitHH->setDescription('Join us for the exclusive launch of the ISM Data Science Institute – a roadshow presenting leading research, industry partnerships, and study programs at the Hamburg campus.');
        $summitHH->setIsActive(true);
        $manager->persist($summitHH);

        $summitDO = new Summit();
        $summitDO->setTitle('ISM Data Science Summit 2025 – Dortmund');
        $summitDO->setCity('Dortmund');
        $summitDO->setLocation('ISM Dortmund Campus');
        $summitDO->setAddress('Otto-Hahn-Straße 19, 44227 Dortmund');
        $summitDO->setEventDate(new \DateTime('2025-10-22'));
        $summitDO->setCapacity(120);
        $summitDO->setDescription('Roadshow stop at Dortmund presenting the new ISM Data Science Institute.');
        $summitDO->setIsActive(false);
        $manager->persist($summitDO);

        $summitMU = new Summit();
        $summitMU->setTitle('ISM Data Science Summit 2025 – Munich');
        $summitMU->setCity('Munich');
        $summitMU->setLocation('ISM Munich Campus');
        $summitMU->setAddress('Bavariaring 26, 80336 Munich');
        $summitMU->setEventDate(new \DateTime('2025-11-10'));
        $summitMU->setCapacity(100);
        $summitMU->setDescription('Final roadshow stop in Munich for the ISM Data Science Institute presentation.');
        $summitMU->setIsActive(false);
        $manager->persist($summitMU);

        // ─── Test Registrations ───────────────────────────────────────
        $guests = [
            ['Dr.', 'Maria', 'Müller', 'maria.mueller@example.com', '+49 40 12345678', 'Allianz SE', 'Head of Data Analytics', Registration::MEAL_VEGAN, null, true, true],
            ['Prof. Dr.', 'Thomas', 'Schneider', 't.schneider@uni-hamburg.de', '+49 40 87654321', 'Universität Hamburg', 'Professor of Data Science', Registration::MEAL_STANDARD, null, false, true],
            ['', 'Laura', 'Becker', 'laura.becker@startup.io', '+49 151 22334455', 'DataStart GmbH', 'Data Engineer', Registration::MEAL_VEGETARIAN, 'No onions please', true, true],
            ['', 'Jonas', 'Weber', 'jonas.weber@consulting.de', null, 'McKinsey & Company', 'Senior Consultant', Registration::MEAL_GLUTEN_FREE, 'Celiac disease', false, true],
            ['Dr.', 'Aisha', 'Yilmaz', 'a.yilmaz@bmw.de', '+49 89 77889900', 'BMW Group', 'AI Research Lead', Registration::MEAL_HALAL, null, true, true],
            ['', 'Felix', 'Richter', 'felix.richter@sap.com', null, 'SAP SE', 'Product Manager', Registration::MEAL_STANDARD, null, true, true],
            ['', 'Sophie', 'König', 'sophie.koenig@otto.de', '+49 40 55667788', 'OTTO Group', 'Machine Learning Engineer', Registration::MEAL_VEGAN, 'Nut allergy', false, true],
            ['Prof.', 'Michael', 'Fischer', 'm.fischer@ism.de', null, 'ISM', 'Dean of Faculty', Registration::MEAL_STANDARD, null, false, true],
            ['', 'Anna', 'Hoffmann', 'anna@freelance.de', null, 'Freelance', 'Data Consultant', Registration::MEAL_VEGETARIAN, null, true, true],
            ['Dr.', 'Klaus', 'Schmidt', 'k.schmidt@bosch.de', '+49 711 400-0', 'Robert Bosch GmbH', 'Director R&D', Registration::MEAL_STANDARD, null, false, true],
        ];

        foreach ($guests as $g) {
            $reg = new Registration();
            $reg->setSummit($summitHH);
            $reg->setTitle($g[0] ?: null);
            $reg->setFirstName($g[1]);
            $reg->setLastName($g[2]);
            $reg->setEmail($g[3]);
            $reg->setPhone($g[4]);
            $reg->setCompany($g[5]);
            $reg->setJobTitle($g[6]);
            $reg->setMealPreference($g[7]);
            $reg->setDietaryNotes($g[8]);
            $reg->setNewsletterConsent($g[9]);
            $reg->setDataProtectionConsent($g[10]);
            $reg->setStatus(Registration::STATUS_CONFIRMED);
            $reg->setRegisteredAt(new \DateTime('-' . rand(1, 30) . ' days'));
            $manager->persist($reg);
        }

        // One cancelled registration
        $cancelled = new Registration();
        $cancelled->setSummit($summitHH);
        $cancelled->setFirstName('Hans');
        $cancelled->setLastName('Gruber');
        $cancelled->setEmail('h.gruber@example.com');
        $cancelled->setMealPreference(Registration::MEAL_STANDARD);
        $cancelled->setDataProtectionConsent(true);
        $cancelled->setStatus(Registration::STATUS_CANCELLED);
        $cancelled->setRegisteredAt(new \DateTime('-15 days'));
        $manager->persist($cancelled);

        $manager->flush();

        echo "\n✅ Fixtures loaded:\n";
        echo "   - Admin: admin@ism.de / admin123\n";
        echo "   - 3 Summits (Hamburg=active)\n";
        echo "   - 10 confirmed + 1 cancelled registrations\n\n";
    }
}
