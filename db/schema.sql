-- ============================================================
--  GINJO LINKER — Database Schema v3
-- ============================================================
CREATE DATABASE IF NOT EXISTS ginjo_linker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ginjo_linker;

CREATE TABLE IF NOT EXISTS Admin (
    Admin_ID INT AUTO_INCREMENT PRIMARY KEY, F_name VARCHAR(25) NOT NULL, M_name VARCHAR(25),
    L_name VARCHAR(25) NOT NULL, Phone_No VARCHAR(15) NOT NULL UNIQUE, Position VARCHAR(25) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE, Password_Hash VARCHAR(255) NOT NULL,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS Bank (
    Bank_ID INT AUTO_INCREMENT PRIMARY KEY, Bank_name VARCHAR(100) NOT NULL,
    Branch_name VARCHAR(100) NOT NULL, Region VARCHAR(50), City VARCHAR(50), Sub_City VARCHAR(50),
    Address VARCHAR(150), Account_No VARCHAR(30), Account_Name VARCHAR(100), Admin_ID INT,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Admin_ID) REFERENCES Admin(Admin_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Agent (
    Branch_ID INT AUTO_INCREMENT PRIMARY KEY, Branch_name VARCHAR(100) NOT NULL,
    Phone_No VARCHAR(15), Office_No VARCHAR(20), Country VARCHAR(50) DEFAULT 'Ethiopia',
    Region VARCHAR(50), City VARCHAR(50), Address VARCHAR(150), POBox VARCHAR(30), Admin_ID INT,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Admin_ID) REFERENCES Admin(Admin_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Affluent (
    Affluent_ID INT AUTO_INCREMENT PRIMARY KEY, F_name VARCHAR(25) NOT NULL, M_name VARCHAR(25),
    L_name VARCHAR(25) NOT NULL, Phone_No VARCHAR(15), Email VARCHAR(100) NOT NULL UNIQUE,
    Password_Hash VARCHAR(255) NOT NULL, Country VARCHAR(50), Region VARCHAR(50), City VARCHAR(50),
    Address VARCHAR(150), Bio TEXT, Finance TINYINT(1) DEFAULT 0, Health TINYINT(1) DEFAULT 0,
    Material TINYINT(1) DEFAULT 0, Wallet_Balance DECIMAL(12,2) DEFAULT 0,
    Status ENUM('active','inactive','pending') DEFAULT 'pending',
    Theme ENUM('dark','light') DEFAULT 'dark', Reset_Token VARCHAR(100), Reset_Expiry DATETIME,
    Admin_ID INT, Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Admin_ID) REFERENCES Admin(Admin_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Destitute (
    Kebele_ID INT AUTO_INCREMENT PRIMARY KEY, F_name VARCHAR(25) NOT NULL, M_name VARCHAR(25),
    L_name VARCHAR(25) NOT NULL, Phone_No VARCHAR(15), Date_of_Birth DATE, Age INT,
    Zone VARCHAR(50), Kebele VARCHAR(50), City VARCHAR(50), Address VARCHAR(150),
    Finance TINYINT(1) DEFAULT 0, Health TINYINT(1) DEFAULT 0, Material TINYINT(1) DEFAULT 0,
    Goal_Amount DECIMAL(12,2) DEFAULT 0, Raised_Amount DECIMAL(12,2) DEFAULT 0,
    Story TEXT, Notes TEXT,
    CBE_Account VARCHAR(25), CBE_Account_Name VARCHAR(100), Telebirr_No VARCHAR(15),
    Status ENUM('waiting','matched','supported') DEFAULT 'waiting', Admin_ID INT NOT NULL,
    Registered_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Admin_ID) REFERENCES Admin(Admin_ID)
);
CREATE TABLE IF NOT EXISTS Matching (
    Match_ID INT AUTO_INCREMENT PRIMARY KEY, Affluent_ID INT NOT NULL, Destitute_ID INT NOT NULL,
    Match_Type ENUM('Finance','Health','Material') NOT NULL, Amount DECIMAL(12,2) DEFAULT 0,
    Status ENUM('proposed','accepted','completed','cancelled') DEFAULT 'proposed',
    Matched_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Affluent_ID) REFERENCES Affluent(Affluent_ID) ON DELETE CASCADE,
    FOREIGN KEY (Destitute_ID) REFERENCES Destitute(Kebele_ID) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS WalletTransaction (
    Txn_ID INT AUTO_INCREMENT PRIMARY KEY,
    Affluent_ID INT NOT NULL,
    Destitute_ID INT DEFAULT NULL,
    Match_ID INT DEFAULT NULL,
    Txn_Type ENUM('topup','donation') NOT NULL,
    Method ENUM('CBE','Telebirr') DEFAULT 'CBE',
    Amount DECIMAL(12,2) NOT NULL,
    Reference VARCHAR(80),
    Note TEXT,
    Status ENUM('pending','completed','failed') DEFAULT 'pending',
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Affluent_ID) REFERENCES Affluent(Affluent_ID) ON DELETE CASCADE,
    FOREIGN KEY (Destitute_ID) REFERENCES Destitute(Kebele_ID) ON DELETE SET NULL,
    FOREIGN KEY (Match_ID) REFERENCES Matching(Match_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Send (
    Send_ID INT AUTO_INCREMENT PRIMARY KEY, Affluent_ID INT NOT NULL, Branch_ID INT NOT NULL,
    Amount DECIMAL(12,2) DEFAULT 0, Send_Type ENUM('Finance','Health','Material') NOT NULL,
    Note TEXT, Sent_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Affluent_ID) REFERENCES Affluent(Affluent_ID) ON DELETE CASCADE,
    FOREIGN KEY (Branch_ID) REFERENCES Agent(Branch_ID)
);
CREATE TABLE IF NOT EXISTS Transfer (
    Transfer_ID INT AUTO_INCREMENT PRIMARY KEY, Affluent_ID INT NOT NULL, Bank_ID INT NOT NULL,
    Destitute_ID INT, Amount DECIMAL(12,2) NOT NULL,
    Status ENUM('pending','completed','failed') DEFAULT 'pending', Reference_No VARCHAR(50),
    Transferred_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Affluent_ID) REFERENCES Affluent(Affluent_ID) ON DELETE CASCADE,
    FOREIGN KEY (Bank_ID) REFERENCES Bank(Bank_ID),
    FOREIGN KEY (Destitute_ID) REFERENCES Destitute(Kebele_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Blog (
    Blog_ID INT AUTO_INCREMENT PRIMARY KEY, Title VARCHAR(200) NOT NULL,
    Slug VARCHAR(200) NOT NULL UNIQUE, Content LONGTEXT NOT NULL, Excerpt VARCHAR(400),
    Category ENUM('story','news','impact','announcement') DEFAULT 'story',
    Status ENUM('published','draft') DEFAULT 'draft', Cover_Emoji VARCHAR(10) DEFAULT '📰',
    Admin_ID INT, Views INT DEFAULT 0,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (Admin_ID) REFERENCES Admin(Admin_ID) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS Chat (
    Chat_ID INT AUTO_INCREMENT PRIMARY KEY,
    Sender_Role ENUM('admin','affluent') NOT NULL, Sender_ID INT NOT NULL,
    Receiver_Role ENUM('admin','affluent') NOT NULL, Receiver_ID INT NOT NULL,
    Message TEXT NOT NULL, Is_Read TINYINT(1) DEFAULT 0,
    Sent_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS Notifications (
    Notif_ID INT AUTO_INCREMENT PRIMARY KEY, User_Role ENUM('admin','affluent') NOT NULL,
    User_ID INT NOT NULL, Type VARCHAR(50) NOT NULL, Title VARCHAR(150) NOT NULL,
    Message TEXT NOT NULL, Is_Read TINYINT(1) DEFAULT 0,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS ActivityLog (
    Log_ID INT AUTO_INCREMENT PRIMARY KEY, Actor_Role ENUM('admin','affluent') NOT NULL,
    Actor_ID INT NOT NULL, Actor_Name VARCHAR(60), Action VARCHAR(100) NOT NULL,
    Details TEXT, IP_Address VARCHAR(45), Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS BankTransaction (
    Txn_ID INT AUTO_INCREMENT PRIMARY KEY, Match_ID INT, Affluent_ID INT, Destitute_ID INT,
    Amount DECIMAL(12,2) NOT NULL, Txn_Type ENUM('Finance','Health','Material') DEFAULT 'Finance',
    Status ENUM('pending','completed','failed') DEFAULT 'pending', Reference VARCHAR(50),
    Month TINYINT, Year SMALLINT, Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Match_ID) REFERENCES Matching(Match_ID) ON DELETE SET NULL,
    FOREIGN KEY (Affluent_ID) REFERENCES Affluent(Affluent_ID) ON DELETE SET NULL,
    FOREIGN KEY (Destitute_ID) REFERENCES Destitute(Kebele_ID) ON DELETE SET NULL
);

-- ==============================================
--  SEED DATA — Admin: jonex | Donor: naol
-- ==============================================

-- Admin: jonex (password: password)
INSERT IGNORE INTO Admin (F_name,M_name,L_name,Phone_No,Position,Email,Password_Hash)
VALUES ('Jonex','','Admin','+251900000001','Super Admin','jonex@ginjokebele.gov.et','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- GinjoLinker CBE account (donors top up to this)
INSERT IGNORE INTO Bank (Bank_name,Branch_name,Region,City,Sub_City,Account_No,Account_Name,Admin_ID)
VALUES ('Commercial Bank of Ethiopia','Ginjo Branch','Oromia','Jimma','Ginjo','1000123456789','GinjoLinker Aid Fund',1);

-- Kebele Agent Office (POBox for material/health)
INSERT IGNORE INTO Agent (Branch_name,Phone_No,Region,City,Address,POBox,Admin_ID)
VALUES ('Ginjo Kebele Office','+251911000001','Oromia','Jimma','Ginjo Kebele, Jimma','P.O.Box 127, Jimma, Oromia',1);

-- Donor: naol (password: password)
INSERT IGNORE INTO Affluent (F_name,M_name,L_name,Phone_No,Email,Password_Hash,Country,Region,City,Finance,Health,Material,Wallet_Balance,Status,Admin_ID)
VALUES ('Naol','','Donor','+251911000002','naol@gmail.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Ethiopia','Oromia','Jimma',1,1,1,0,'active',1);

-- 3 Destitutes with stories and bank accounts
INSERT IGNORE INTO Destitute (F_name,M_name,L_name,Phone_No,Age,Zone,Kebele,City,Address,Finance,Health,Material,Goal_Amount,Story,Notes,CBE_Account,CBE_Account_Name,Telebirr_No,Status,Admin_ID) VALUES
(
  'Amina','','Hassan','+251912000001',68,'Jimma Zone','Ginjo Kebele 03','Jimma','House No. 45, Ginjo Kebele, Jimma',1,1,0,3500,
  'Amina is a 68-year-old widow who lost her husband to illness three years ago. She lives alone in a small mud-brick home with a leaking roof. Her only son moved to Addis Ababa seeking work but sends no money back. Amina suffers from chronic knee pain that makes it impossible to farm or carry goods to market. She survives on the generosity of neighbours who occasionally share their meals. She needs financial support for daily food expenses and regular doctor consultations at Jimma University Hospital.',
  'Needs monthly financial support of ~ETB 2,500 for food and ~ETB 1,000 for medication. Health appointments every 2 weeks.',
  '1000900001234','Amina Hassan','0912000001','waiting',1
),
(
  'Tesfaye','Bekele','Girma','+251913000002',12,'Jimma Zone','Ginjo Kebele 01','Jimma','Near Ginjo Primary School, Jimma',0,1,1,5000,
  'Tesfaye is a 12-year-old orphan whose parents both passed away from COVID complications in 2021. He was taken in by his elderly grandmother, Birke, who is 74 and can barely walk. Tesfaye dropped out of Grade 4 because he had no school supplies, uniform, or lunch money. He is a bright, curious child who desperately wants to return to school. The grandmother receives no pension or income. They share a single room and cook once a day if food is available. Tesfaye needs school materials, clothing, and health check-ups.',
  'Priority: school uniform, bag, books (Grade 4). Also needs medical check-up and nutrition support. Grandmother also needs periodic health visits.',
  NULL,'N/A',NULL,'waiting',1
),
(
  'Fatuma','Ali','Seid','+251914000003',35,'Jimma Zone','Ginjo Kebele 05','Jimma','Suk Street, House No. 12, Ginjo, Jimma',1,0,1,6000,
  'Fatuma is a 35-year-old mother of four young children (ages 2 to 9). Her husband abandoned the family two years ago, leaving no support. She has been struggling to pay rent of ETB 800/month and feed four children on occasional daily labour earnings of ETB 100-150 when work is available. Her youngest child is malnourished and was recently discharged from Jimma University hospital with a follow-up requirement. Fatuma is skilled at weaving but has no capital to buy materials. She needs financial support to stabilise the family and small capital to restart her weaving business so she can become self-sufficient.',
  'Immediate need: rent (ETB 800/month) + food for 4 children. Long-term: ETB 3,000 seed capital for weaving materials to become independent.',
  '1000900005678','Fatuma Ali Seid','0914000003','waiting',1
);
(
  'LemLem ','Gemechu','Admasu','+251913000002',23,'Jimma Zone','Ginjo Kebele 01','Jimma','Near Ginjo Primary School, Jimma',0,1,1,5000,
  'Lemlem is a 23-year-old  whose parents both passed away from COVID complications in 2021. She was taken in by her elderly grandmother, Birke, who is 74 and can barely walk. Lemlem dropped out of Grade 4 because she had no school supplies, uniform, or lunch money. She is a bright, curious child who desperately wants to return to school. The grandmother receives no pension or income. They share a single room and cook once a day if food is available. Lemlem needs school materials, clothing, and health check-ups.',
  'Priority: school uniform, bag, books (Grade 4). Also needs medical check-up and nutrition support. Grandmother also needs periodic health visits.',
  NULL,'N/A',NULL,'waiting',1
),
(
  'Abeba ','Kebede','Feyesa','+251914000003',42,'Jimma Zone','Ginjo Kebele 05','Jimma','Suk Street, House No. 12, Ginjo, Jimma',1,0,1,6000,
  'Abeba is a 42-year-old mother of four young children (ages 2 to 9). Her husband abandoned the family two years ago, leaving no support. She has been struggling to pay rent of ETB 800/month and feed four children on occasional daily labour earnings of ETB 100-150 when work is available. Her youngest child is malnourished and was recently discharged from Jimma University hospital with a follow-up requirement. Abeba is skilled at weaving but has no capital to buy materials. She needs financial support to stabilise the family and small capital to restart her weaving business so she can become self-sufficient.',
  'Immediate need: rent (ETB 800/month) + food for 4 children. Long-term: ETB 3,000 seed capital for weaving materials to become independent.',
  '1000900005678','Abeba Kebede Feyesa','0914000003','waiting',1
),
(
  'Gammada','Gemechu','Abebe','+251912000001',68,'Jimma Zone','Ginjo Kebele 03','Jimma','House No. 45, Ginjo Kebele, Jimma',1,1,0,3500,
  'Amina is a 68-year-old widow who lost her husband to illness three years ago. She lives alone in a small mud-brick home with a leaking roof. Her only son moved to Addis Ababa seeking work but sends no money back. Amina suffers from chronic knee pain that makes it impossible to farm or carry goods to market. She survives on the generosity of neighbours who occasionally share their meals. She needs financial support for daily food expenses and regular doctor consultations at Jimma University Hospital.',
  'Needs monthly financial support of ~ETB 2,500 for food and ~ETB 1,000 for medication. Health appointments every 2 weeks.',
  '1000900001234','Gammada Gemechu Abebe','0912000001','waiting',1
),

-- Sample blog posts
INSERT IGNORE INTO Blog (Title,Slug,Content,Excerpt,Category,Status,Cover_Emoji,Admin_ID) VALUES
('Welcome to GinjoLinker','welcome-to-ginjolinker','GinjoLinker is a community platform that connects generous donors with destitute individuals in Ginjo Kebele. Our mission is to make aid distribution transparent, efficient, and dignified for all. The admin registers each beneficiary with full details and matches them to a donor who can help directly.','Learn about GinjoLinker and how it is transforming community aid in Ginjo Kebele.','announcement','published','🌟',1),
('Amina''s Story — A Widow''s Quiet Struggle','amina-story','Amina Hassan, 68, has lived in the same small home in Ginjo for over forty years. Her husband, a farmer, passed away three years ago from kidney disease. Since then she has had no income. Her chronic knee pain prevents her from working, and she relies entirely on neighbours for food. GinjoLinker matched her with a donor who now covers her monthly food and medication costs. "I did not want to ask for help," she says softly. "But now I eat every day."','Amina, 68, describes what consistent support has meant for her dignity and daily life.','story','published','❤',1),
('How Your Donation Reaches the Right Person','how-donations-reach','When you donate through GinjoLinker, your contribution goes through a verified, direct process. The admin carefully registers each beneficiary, documents their needs, and links their personal bank account. You as a donor are matched by the admin and can transfer money directly to the beneficiary''s CBE or Telebirr account. For material and health support, you drop items at the Kebele POBox address. Every step is recorded.','A transparent look at how donations move directly from donor to beneficiary.','story','published','💰',1),
('42 Families Receive Food Support','42-families-food-support','In the last season, 42 families in Ginjo Kebele received monthly food packages through GinjoLinker. Each package contained essential food items including flour, oil, and lentils. This was made possible by donors who transferred directly to beneficiaries.','42 families received monthly food packages through our platform.','impact','published','🌾',1);

INSERT IGNORE INTO BankTransaction (Amount,Txn_Type,Status,Reference,Month,Year) VALUES
(5000,'Finance','completed','CBE-2025-001',1,2025),(3200,'Health','completed','CBE-2025-002',1,2025),
(7500,'Finance','completed','CBE-2025-003',2,2025),(2800,'Material','completed','CBE-2025-004',2,2025),
(9000,'Finance','completed','CBE-2025-005',3,2025),(4500,'Health','completed','CBE-2025-006',3,2025);
