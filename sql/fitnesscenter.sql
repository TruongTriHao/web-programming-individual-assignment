CREATE DATABASE IF NOT EXISTS fitnesscenter CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE fitnesscenter;

SET
    FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS class_bookings;

DROP TABLE IF EXISTS class_schedules;

DROP TABLE IF EXISTS fitness_classes;

DROP TABLE IF EXISTS trainers;

DROP TABLE IF EXISTS user_memberships;

DROP TABLE IF EXISTS membership_plans;

DROP TABLE IF EXISTS class_categories;

DROP TABLE IF EXISTS users;

SET
    FOREIGN_KEY_CHECKS = 1;

CREATE TABLE
    users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin', 'member', 'trainer') NOT NULL DEFAULT 'member',
        account_status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

CREATE TABLE
    trainers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL UNIQUE,
        specialization VARCHAR(150) NOT NULL,
        biography TEXT NOT NULL,
        profile_photo_path VARCHAR(255) NOT NULL DEFAULT 'public/images/empty_photo.webp',
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_trainers_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
    );

CREATE TABLE
    class_categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    );

CREATE TABLE
    fitness_classes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        category_id INT UNSIGNED NOT NULL,
        trainer_id INT UNSIGNED NULL,
        name VARCHAR(150) NOT NULL,
        description TEXT,
        duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
        capacity SMALLINT UNSIGNED NOT NULL,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        image_path VARCHAR(255) NOT NULL DEFAULT 'public/images/empty_photo.webp',
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_fitness_classes_category FOREIGN KEY (category_id) REFERENCES class_categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
        CONSTRAINT fk_fitness_classes_trainer FOREIGN KEY (trainer_id) REFERENCES trainers (id) ON UPDATE CASCADE ON DELETE SET NULL,
        INDEX idx_fitness_classes_trainer (trainer_id)
    );

CREATE TABLE
    membership_plans (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        duration_days SMALLINT UNSIGNED NOT NULL,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

CREATE TABLE
    user_memberships (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        membership_plan_id INT UNSIGNED NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_user_memberships_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE,
        CONSTRAINT fk_user_memberships_plan FOREIGN KEY (membership_plan_id) REFERENCES membership_plans (id) ON UPDATE CASCADE ON DELETE RESTRICT,
        UNIQUE KEY uq_user_membership_period (user_id, membership_plan_id, start_date),
        INDEX idx_user_memberships_active (user_id, status, start_date, end_date)
    );

CREATE TABLE
    class_schedules (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fitness_class_id INT UNSIGNED NOT NULL,
        schedule_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        room VARCHAR(100) NOT NULL DEFAULT 'Main Studio',
        status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_class_schedules_class FOREIGN KEY (fitness_class_id) REFERENCES fitness_classes (id) ON UPDATE CASCADE ON DELETE RESTRICT,
        INDEX idx_class_schedules_lookup (fitness_class_id, schedule_date, status)
    );

CREATE TABLE
    class_bookings (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        schedule_id INT UNSIGNED NOT NULL,
        status ENUM('booked', 'cancelled') NOT NULL DEFAULT 'booked',
        active_booking TINYINT(1) GENERATED ALWAYS AS (IF (status = 'booked', 1, NULL)) VIRTUAL,
        booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        cancelled_at TIMESTAMP NULL,
        CONSTRAINT fk_class_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE,
        CONSTRAINT fk_class_bookings_schedule FOREIGN KEY (schedule_id) REFERENCES class_schedules (id) ON UPDATE CASCADE ON DELETE RESTRICT,
        UNIQUE KEY uq_active_booking (user_id, schedule_id, active_booking),
        INDEX idx_class_bookings_schedule (schedule_id, status)
    );

INSERT INTO
    users (
        id,
        full_name,
        email,
        password_hash,
        role,
        account_status
    )
VALUES
    (
        1,
        'Administrator',
        'admin@fitnesscenter.local',
        '$2y$10$mJobJOXdqrSDuuNdHjW9P.PQyMTZ5VrrUrmJV9ZkWw.FlYNjsyGtK',
        'admin',
        'active'
    ),
    (
        2,
        'Demo Member',
        'member@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        3,
        'Alex Morgan',
        'trainer@fitnesscenter.local',
        '$2y$10$KKq2sjZI39o8OUnZAbKfnuOewHu8fYlnPQDs6rYHNcMYbI40tQzdq',
        'trainer',
        'active'
    ),
    (
        4,
        'Mai Tran',
        'mai.tran@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        5,
        'Morgan Chen',
        'morgan.chen@fitnesscenter.local',
        '$2y$10$KKq2sjZI39o8OUnZAbKfnuOewHu8fYlnPQDs6rYHNcMYbI40tQzdq',
        'trainer',
        'active'
    ),
    (
        6,
        'Linh Pham',
        'linh.pham@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        7,
        'Jordan Lee',
        'jordan.lee@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        8,
        'Riley Carter',
        'riley.carter@fitnesscenter.local',
        '$2y$10$KKq2sjZI39o8OUnZAbKfnuOewHu8fYlnPQDs6rYHNcMYbI40tQzdq',
        'trainer',
        'active'
    ),
    (
        9,
        'Minh Nguyen',
        'minh.nguyen@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        10,
        'Sofia Patel',
        'sofia.patel@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        11,
        'Noah Garcia',
        'noah.garcia@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'active'
    ),
    (
        12,
        'Ethan Brooks',
        'ethan.brooks@fitnesscenter.local',
        '$2y$10$otwkhcwdTrKa1V7Qai4im.HV/SKnpGrydXv/w4eAvfH3CFomNr3ny',
        'member',
        'inactive'
    ),
    (
        13,
        'Casey Reed',
        'casey.reed@fitnesscenter.local',
        '$2y$10$KKq2sjZI39o8OUnZAbKfnuOewHu8fYlnPQDs6rYHNcMYbI40tQzdq',
        'trainer',
        'inactive'
    );

INSERT INTO
    trainers (id, user_id, specialization, biography, status)
VALUES
    (
        1,
        3,
        'Strength and Functional Training',
        'Alex helps members build practical strength, improve movement quality, and train with confidence.',
        'active'
    ),
    (
        2,
        5,
        'Yoga and Mobility',
        'Morgan teaches mindful movement, yoga foundations, and practical mobility for everyday life.',
        'active'
    ),
    (
        3,
        8,
        'Cardio and Indoor Cycling',
        'Riley leads energetic cardio and cycling sessions for a range of fitness levels.',
        'active'
    ),
    (
        4,
        13,
        'Strength Conditioning',
        'Casey focuses on safe strength progressions and beginner-friendly conditioning.',
        'inactive'
    );

INSERT INTO
    class_categories (id, name, description)
VALUES
    (
        1,
        'Strength Training',
        'Classes focused on strength and resistance training.'
    ),
    (
        2,
        'Cardio',
        'Classes focused on cardiovascular fitness and endurance.'
    ),
    (
        3,
        'Mind & Body',
        'Classes focused on flexibility, balance, and relaxation.'
    );

INSERT INTO
    fitness_classes (
        id,
        category_id,
        trainer_id,
        name,
        description,
        duration_minutes,
        capacity,
        price,
        image_path,
        status
    )
VALUES
    (
        1,
        1,
        1,
        'Strength Fundamentals',
        'Learn proper lifting techniques and build full-body strength.',
        60,
        15,
        25.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        2,
        1,
        1,
        'Functional Training',
        'Improve strength, mobility, and everyday movement.',
        60,
        15,
        25.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        3,
        2,
        1,
        'HIIT Burn',
        'A high-intensity interval workout designed to build endurance.',
        45,
        20,
        20.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        4,
        2,
        1,
        'Indoor Cycling',
        'An instructor-led cycling session with varied intensity.',
        45,
        20,
        20.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        5,
        3,
        1,
        'Yoga Flow',
        'Practice guided yoga movements, balance, and flexibility.',
        60,
        18,
        22.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        6,
        3,
        1,
        'Pilates Basics',
        'Develop core stability, body awareness, and controlled movement.',
        50,
        15,
        22.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        7,
        1,
        1,
        'Strength Circuit',
        'Rotate through guided resistance stations to build balanced full-body strength.',
        50,
        12,
        27.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        8,
        2,
        3,
        'Boxing Conditioning',
        'Practice boxing combinations and cardio intervals with no sparring required.',
        45,
        16,
        24.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        9,
        3,
        2,
        'Restorative Yoga',
        'Use gentle poses and breathing techniques to improve flexibility and relaxation.',
        60,
        14,
        21.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        10,
        3,
        2,
        'Pilates Flow',
        'Build core control and posture through a sequence of low-impact Pilates movements.',
        50,
        12,
        23.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        11,
        2,
        3,
        'Interval Cycling',
        'Alternate cycling efforts and recovery periods in an instructor-led class.',
        45,
        18,
        22.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        12,
        3,
        2,
        'Mobility and Stretch',
        'Improve range of motion with guided mobility drills and full-body stretches.',
        40,
        16,
        18.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        13,
        2,
        3,
        'Weekend Bootcamp',
        'Combine bodyweight strength and cardio exercises in a scalable group workout.',
        55,
        20,
        26.00,
        'public/images/empty_photo.webp',
        'active'
    ),
    (
        14,
        1,
        4,
        'Beginner Strength Workshop',
        'A beginner-friendly introduction to resistance training equipment and technique.',
        60,
        14,
        20.00,
        'public/images/empty_photo.webp',
        'inactive'
    );

INSERT INTO
    membership_plans (
        id,
        name,
        description,
        duration_days,
        price,
        status
    )
VALUES
    (
        1,
        'Monthly Membership',
        'Unlimited access to scheduled fitness classes for 30 days.',
        30,
        49.00,
        'active'
    ),
    (
        2,
        'Annual Membership',
        'Unlimited access to scheduled fitness classes for one year.',
        365,
        399.00,
        'active'
    ),
    (
        3,
        'Quarterly Membership',
        'Unlimited access to scheduled fitness classes for 90 days.',
        90,
        129.00,
        'active'
    ),
    (
        4,
        'Off-Peak Membership',
        'Access to scheduled fitness classes during quieter hours for 30 days.',
        30,
        35.00,
        'active'
    ),
    (
        5,
        'Student Membership',
        'A discounted 30-day membership for students.',
        30,
        39.00,
        'active'
    );

INSERT INTO
    user_memberships (
        user_id,
        membership_plan_id,
        start_date,
        end_date,
        status
    )
VALUES
    (
        2,
        1,
        CURRENT_DATE,
        DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),
        'active'
    ),
    (
        4,
        3,
        CURRENT_DATE,
        DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY),
        'active'
    ),
    (
        6,
        1,
        DATE_SUB(CURRENT_DATE, INTERVAL 10 DAY),
        DATE_ADD(CURRENT_DATE, INTERVAL 20 DAY),
        'active'
    ),
    (
        7,
        1,
        DATE_SUB(CURRENT_DATE, INTERVAL 60 DAY),
        DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY),
        'expired'
    ),
    (
        9,
        2,
        DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY),
        DATE_ADD(CURRENT_DATE, INTERVAL 335 DAY),
        'active'
    ),
    (
        10,
        4,
        DATE_SUB(CURRENT_DATE, INTERVAL 10 DAY),
        DATE_ADD(CURRENT_DATE, INTERVAL 20 DAY),
        'cancelled'
    ),
    (
        11,
        5,
        CURRENT_DATE,
        DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),
        'active'
    );

INSERT INTO
    class_schedules (
        id,
        fitness_class_id,
        schedule_date,
        start_time,
        end_time,
        room,
        status
    )
VALUES
    (
        1,
        1,
        DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),
        '09:00:00',
        '10:00:00',
        'Strength Studio',
        'active'
    ),
    (
        2,
        2,
        DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),
        '18:00:00',
        '19:00:00',
        'Functional Studio',
        'active'
    ),
    (
        3,
        3,
        DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY),
        '17:30:00',
        '18:15:00',
        'Cardio Room',
        'active'
    ),
    (
        4,
        5,
        DATE_ADD(CURRENT_DATE, INTERVAL 4 DAY),
        '08:00:00',
        '09:00:00',
        'Mind & Body Studio',
        'active'
    ),
    (
        5,
        7,
        DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),
        '07:00:00',
        '07:50:00',
        'Strength Studio',
        'active'
    ),
    (
        6,
        8,
        DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),
        '18:30:00',
        '19:15:00',
        'Cardio Room',
        'active'
    ),
    (
        7,
        9,
        DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),
        '08:00:00',
        '09:00:00',
        'Mind & Body Studio',
        'active'
    ),
    (
        8,
        10,
        DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY),
        '17:00:00',
        '17:50:00',
        'Pilates Studio',
        'active'
    ),
    (
        9,
        11,
        DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY),
        '19:00:00',
        '19:45:00',
        'Cycle Room',
        'active'
    ),
    (
        10,
        12,
        DATE_ADD(CURRENT_DATE, INTERVAL 4 DAY),
        '09:00:00',
        '09:40:00',
        'Movement Studio',
        'active'
    ),
    (
        11,
        13,
        DATE_ADD(CURRENT_DATE, INTERVAL 5 DAY),
        '07:00:00',
        '07:55:00',
        'Main Studio',
        'active'
    ),
    (
        12,
        14,
        DATE_ADD(CURRENT_DATE, INTERVAL 5 DAY),
        '10:00:00',
        '11:00:00',
        'Strength Studio',
        'cancelled'
    ),
    (
        13,
        1,
        DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY),
        '09:00:00',
        '10:00:00',
        'Strength Studio',
        'active'
    ),
    (
        14,
        3,
        DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY),
        '18:00:00',
        '18:45:00',
        'Cardio Room',
        'active'
    ),
    (
        15,
        5,
        DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY),
        '08:00:00',
        '09:00:00',
        'Mind & Body Studio',
        'active'
    ),
    (
        16,
        6,
        DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY),
        '13:00:00',
        '13:50:00',
        'Pilates Studio',
        'cancelled'
    );

INSERT INTO
    class_bookings (user_id, schedule_id, status, cancelled_at)
VALUES
    (2, 5, 'booked', NULL),
    (4, 5, 'booked', NULL),
    (6, 5, 'booked', NULL),
    (2, 6, 'booked', NULL),
    (9, 6, 'booked', NULL),
    (4, 7, 'booked', NULL),
    (11, 7, 'booked', NULL),
    (2, 8, 'booked', NULL),
    (6, 8, 'booked', NULL),
    (9, 8, 'booked', NULL),
    (4, 9, 'booked', NULL),
    (11, 9, 'booked', NULL),
    (2, 10, 'booked', NULL),
    (9, 10, 'booked', NULL),
    (4, 11, 'booked', NULL),
    (6, 11, 'booked', NULL),
    (11, 11, 'booked', NULL),
    (2, 13, 'booked', NULL),
    (9, 13, 'booked', NULL),
    (4, 14, 'booked', NULL),
    (6, 14, 'booked', NULL),
    (7, 15, 'cancelled', CURRENT_TIMESTAMP),
    (10, 15, 'cancelled', CURRENT_TIMESTAMP),
    (2, 16, 'cancelled', CURRENT_TIMESTAMP);