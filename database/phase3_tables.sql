-- 5. The days and hours each doctor works
CREATE TABLE doctor_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week TINYINT NOT NULL, -- 1=Monday .. 7=Sunday
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_minutes TINYINT NOT NULL DEFAULT 20, -- length of one appointment
    UNIQUE (doctor_id, day_of_week),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;

-- 6. Every booking
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason VARCHAR(255) NULL,
    status ENUM('booked', 'completed', 'cancelled', 'no_show') NOT NULL DEFAULT 'booked',
    cancel_reason VARCHAR(255) NULL,
    slot_active TINYINT(1) NULL DEFAULT 1, -- 1 = time taken, NULL = cancelled
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (doctor_id, appointment_date, appointment_time, slot_active),
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;

-- 7. What the doctor recorded (one visit per appointment)
CREATE TABLE visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    diagnosis VARCHAR(255) NOT NULL,
    prescription TEXT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

-- 8. Lab tests of a visit
CREATE TABLE lab_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_id INT NOT NULL,
    test_name VARCHAR(100) NOT NULL,
    result VARCHAR(255) NULL,
    file_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES visits(id)
) ENGINE=InnoDB;