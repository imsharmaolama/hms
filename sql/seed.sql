-- ============================================================================
--  HMS - Seed / demo data
--  All demo accounts use the password:  Passw0rd!
--  Apply AFTER schema.sql:
--    mysql -u hms_user -p hms_db < sql/seed.sql
-- ============================================================================
SET NAMES utf8mb4;
SET @PWD := '$2y$12$FD3GEuTnWhwWspOBqT71fOUnlobOFZOA6eUmSJyk3A.ifSI6fW0hq';

-- -------------------------- Departments -------------------------------------
INSERT INTO `departments` (`name`,`description`,`icon`) VALUES
 ('Cardiology',    'Heart and cardiovascular system care.',        'heart'),
 ('Neurology',     'Brain, spine and nervous system specialists.', 'brain'),
 ('Orthopedics',   'Bones, joints, ligaments and muscles.',        'bone'),
 ('Pediatrics',    'Medical care for infants and children.',       'baby'),
 ('Dermatology',   'Skin, hair and nail conditions.',              'skin'),
 ('Emergency',     '24/7 emergency and trauma care.',              'ambulance'),
 ('Radiology',     'Medical imaging and diagnostics.',             'scan'),
 ('Dental',        'Oral health and dental surgery.',              'tooth');

-- -------------------------- Users -------------------------------------------
-- 1 admin, 4 doctors, 1 receptionist, 3 patients
INSERT INTO `users` (`full_name`,`email`,`phone`,`password_hash`,`role`) VALUES
 ('System Administrator','admin@hms.test',      '+1-555-0100',@PWD,'admin'),
 ('Dr. Alice Carter',    'alice@hms.test',      '+1-555-0111',@PWD,'doctor'),
 ('Dr. Brian Okafor',    'brian@hms.test',      '+1-555-0112',@PWD,'doctor'),
 ('Dr. Chen Wei',        'chen@hms.test',       '+1-555-0113',@PWD,'doctor'),
 ('Dr. Dana Mwangi',     'dana@hms.test',       '+1-555-0114',@PWD,'doctor'),
 ('Rita Reception',      'reception@hms.test',  '+1-555-0120',@PWD,'receptionist'),
 ('John Patient',        'john@hms.test',       '+1-555-0131',@PWD,'patient'),
 ('Maria Gomez',         'maria@hms.test',      '+1-555-0132',@PWD,'patient'),
 ('Sam Patel',           'sam@hms.test',        '+1-555-0133',@PWD,'patient');

-- -------------------------- Doctors -----------------------------------------
INSERT INTO `doctors`
  (`user_id`,`department_id`,`full_name`,`email`,`phone`,`specialization`,`qualification`,`experience_yrs`,`consultation_fee`,`gender`,`bio`,`available_days`)
VALUES
 ((SELECT id FROM users WHERE email='alice@hms.test'),(SELECT id FROM departments WHERE name='Cardiology'),
   'Dr. Alice Carter','alice@hms.test','+1-555-0111','Interventional Cardiology','MD, FACC',14,180.00,'female',
   'Board-certified cardiologist focused on preventive heart care.','Mon,Tue,Wed,Fri'),
 ((SELECT id FROM users WHERE email='brian@hms.test'),(SELECT id FROM departments WHERE name='Neurology'),
   'Dr. Brian Okafor','brian@hms.test','+1-555-0112','Clinical Neurology','MD, PhD',11,200.00,'male',
   'Specialist in stroke management and epilepsy.','Mon,Thu,Fri'),
 ((SELECT id FROM users WHERE email='chen@hms.test'),(SELECT id FROM departments WHERE name='Orthopedics'),
   'Dr. Chen Wei','chen@hms.test','+1-555-0113','Sports Orthopedics','MD, MS Ortho',9,150.00,'male',
   'Joint replacement and sports injury expert.','Tue,Wed,Thu,Sat'),
 ((SELECT id FROM users WHERE email='dana@hms.test'),(SELECT id FROM departments WHERE name='Pediatrics'),
   'Dr. Dana Mwangi','dana@hms.test','+1-555-0114','General Pediatrics','MD, FAAP',7,120.00,'female',
   'Caring pediatrician for newborns through adolescence.','Mon,Tue,Wed,Thu,Fri');

-- -------------------------- Patients ----------------------------------------
INSERT INTO `patients`
  (`user_id`,`mrn`,`full_name`,`email`,`phone`,`gender`,`date_of_birth`,`blood_group`,`address`,`emergency_contact`,`allergies`)
VALUES
 ((SELECT id FROM users WHERE email='john@hms.test'),'MRN-0001','John Patient','john@hms.test','+1-555-0131','male','1989-04-12','O+','42 Oak Street, Springfield','+1-555-9001','Penicillin'),
 ((SELECT id FROM users WHERE email='maria@hms.test'),'MRN-0002','Maria Gomez','maria@hms.test','+1-555-0132','female','1995-11-23','A+','8 Pine Avenue, Rivertown','+1-555-9002','None'),
 ((SELECT id FROM users WHERE email='sam@hms.test'),'MRN-0003','Sam Patel','sam@hms.test','+1-555-0133','male','2002-07-05','B+','19 Maple Road, Lakeview','+1-555-9003','Pollen');

-- -------------------------- Medicines ---------------------------------------
INSERT INTO `medicines` (`name`,`category`,`manufacturer`,`unit_price`,`stock_qty`,`reorder_level`,`expiry_date`) VALUES
 ('Amoxicillin 500mg','Antibiotic','MediCorp',0.45,1200,200,'2027-03-01'),
 ('Atorvastatin 20mg','Cardiovascular','HeartWell',0.60,800,150,'2027-06-15'),
 ('Ibuprofen 400mg','Analgesic','PainAway',0.20,2500,300,'2027-01-10'),
 ('Metformin 850mg','Antidiabetic','GlucoLab',0.35,90,150,'2026-12-01'),
 ('Cetirizine 10mg','Antihistamine','AllerFree',0.15,1500,200,'2027-09-20'),
 ('Paracetamol 500mg','Analgesic','PainAway',0.10,40,100,'2026-10-05'),
 ('Omeprazole 20mg','Gastro','GastroPlus',0.50,600,120,'2027-04-18'),
 ('Salbutamol Inhaler','Respiratory','BreatheCo',5.20,75,40,'2027-02-28');

-- -------------------------- Appointments ------------------------------------
INSERT INTO `appointments`
  (`patient_id`,`doctor_id`,`department_id`,`appointment_date`,`appointment_time`,`reason`,`status`)
VALUES
 (1,1,1,CURDATE(),                  '09:30:00','Chest pain evaluation','confirmed'),
 (2,4,4,CURDATE(),                  '11:00:00','Child routine checkup','scheduled'),
 (3,3,3,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'14:00:00','Knee injury follow-up','scheduled'),
 (1,2,2,DATE_ADD(CURDATE(),INTERVAL 2 DAY),'10:15:00','Recurring migraines','scheduled'),
 (2,1,1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'15:30:00','Blood pressure review','completed'),
 (3,4,4,DATE_SUB(CURDATE(),INTERVAL 7 DAY),'08:45:00','Vaccination','completed');

-- -------------------------- Prescriptions -----------------------------------
INSERT INTO `prescriptions` (`patient_id`,`doctor_id`,`appointment_id`,`diagnosis`,`notes`) VALUES
 (2,1,5,'Stage 1 Hypertension','Reduce sodium, recheck in 4 weeks.'),
 (3,4,6,'Seasonal allergic rhinitis','Avoid known allergens.');

INSERT INTO `prescription_items` (`prescription_id`,`medicine_name`,`dosage`,`frequency`,`duration`,`instructions`) VALUES
 (1,'Atorvastatin 20mg','20mg','Once daily','30 days','Take at night'),
 (1,'Amoxicillin 500mg','500mg','Twice daily','7 days','After meals'),
 (2,'Cetirizine 10mg','10mg','Once daily','14 days','Take in the morning');

-- -------------------------- Invoices ----------------------------------------
INSERT INTO `invoices` (`invoice_no`,`patient_id`,`appointment_id`,`subtotal`,`tax`,`discount`,`total`,`status`) VALUES
 ('INV-2026-0001',2,5,180.00,14.40,0.00,194.40,'paid'),
 ('INV-2026-0002',3,6,120.00, 9.60,10.00,119.60,'unpaid');

INSERT INTO `invoice_items` (`invoice_id`,`description`,`quantity`,`unit_price`,`amount`) VALUES
 (1,'Cardiology consultation',1,180.00,180.00),
 (2,'Pediatric consultation',1,120.00,120.00);
