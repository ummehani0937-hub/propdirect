-- PropDirect seed data (schema.sql ke baad import karein)
-- Logins:  admin@propdirect.test / Admin@123   |   aarav.mehta@demo.com / Demo@123
USE propdirect;
SET NAMES utf8mb4;

INSERT INTO users (id,name,email,phone,password_hash,role) VALUES
(1,'PropDirect Admin','admin@propdirect.test','9800000000','$2y$10$SAFRBZXt3vSMlrtSO2KMN.VuA0SWS/dSATsDvVc3OL.capF6CJjrm','admin'),
(2,'Aarav Mehta','aarav.mehta@demo.com','9825011223','$2y$10$xNBFBXYzQ1Df4M1rypXbk.eveUddxldk/InkYrpWTH5.S2YoLbd4u','user');

INSERT INTO plans (id,name,price,days,featured,contact_limit,visit_limit,perks,is_active) VALUES
('basic','Basic Pass',499,30,0,5,2,'["Unlock 5 Owner Contacts","Schedule up to 2 Site Visits","Standard Email Support"]',1),
('premium','Premium Pass',1499,90,1,20,8,'["Unlock 20 Owner Contacts","Schedule 8 Site Visits","Priority Booking Slots","Instant Price Drop Alerts"]',1),
('elite','Elite VIP Pass',3999,365,0,NULL,NULL,'["Unlimited Owner Contacts","Unlimited Site Visits","Dedicated Relationship Manager","Free Legal Title Assist"]',1);

INSERT INTO properties (id,title,purpose,type,city,locality,address,price,price_per_sqft,bedrooms,bathrooms,area,hue,status,is_verified,is_exclusive,rera_approved,construction_status,amenities,description,owner_name,owner_phone,owner_email,posted_by) VALUES
(1,'Skyline Heights 3BHK Residency','Buy','Apartment','Ahmedabad','Prahlad Nagar','B-104 Corporate Rd, Prahlad Nagar',12500000,6756,3,3,1850,210,'Active',1,1,1,'Ready to Move','["Gym","Swimming Pool","Security","Power Backup","Clubhouse"]','Luxury 3BHK apartment in prime location of Prahlad Nagar with dual road frontage and modular kitchen.','Rajesh Sharma','+91 98250 11223','rajesh.sharma@demo.com',NULL),
(2,'Grand Golf View Luxury Villa','Buy','Villa','Gurugram','Golf Course Ext.','Villa 12, Golf Course Extension Sector 62',68000000,10967,5,6,6200,150,'Active',1,1,1,'Under Construction','["Private Pool","Home Theatre","Garden","Smart Home","Power Backup"]','Palatial 5BHK duplex villa featuring private lap pool, home theatre, private elevator, and smart security.','Farah Khan','+91 99100 44332','farah.khan@demo.com',NULL),
(3,'Garden Facing Independent House','Buy','House','Pune','Aundh','Plot 44, Lane 4, Aundh Residential Sector',21000000,7500,4,3,2800,25,'Active',0,0,1,'Ready to Move','["Terrace","Car Porch","Borewell","Solar Panels","Garden"]','Standalone 4-bedroom bungalow with private terrace, mature fruit garden, solar power, and car garage.','Vikram Nair','+91 98900 88776','vikram.nair@demo.com',NULL),
(4,'Hiranandani Bay View Penthouse','Buy','Penthouse','Mumbai','Powai','Tower 4, Hiranandani Gardens, Powai',34500000,16428,3,4,2100,195,'Active',1,1,1,'Ready to Move','["Lake View","Swimming Pool","Gym","Concierge","Power Backup"]','Exclusive top-floor Penthouse commanding views of Powai Lake with Italian marble flooring.','Meera Shah','+91 98200 33441','meera.shah@demo.com',NULL),
(5,'Whitefield Tech Park Office Floor','Commercial','Commercial','Bengaluru','Whitefield','5th Floor, ITPL Main Rd, Whitefield',45000000,11250,0,4,4000,265,'Active',1,0,1,'Ready to Move','["Power Backup","Cafeteria","Conference Rooms","Basement Parking","Lift"]','Fully fitted Grade-A commercial office space equipped with 80 workstations, 3 cabin rooms & server lab.','Arjun Rao','+91 98450 66778','arjun.rao@demo.com',NULL),
(6,'Compact 1BHK Starter Flat','Rent','Apartment','Hyderabad','Kondapur','Block C, Kondapur Heights',22000,34,1,1,650,95,'Active',1,0,0,'Ready to Move','["Park","Lift","Security","Power Backup"]','Fully furnished 1BHK flat close to Gachibowli IT Hub. Includes AC, Smart TV, and fridge.','Sanjay Dutt','+91 97000 55443','sanjay.dutt@demo.com',NULL),
(7,'SG Highway Smart 3BHK Residence','Buy','Apartment','Ahmedabad','SG Highway','C-1202, Titanium Square Residency, SG Highway',9800000,6533,3,3,1500,200,'Active',1,0,1,'Ready to Move','["Gym","Clubhouse","Security","Power Backup","Kids Play Area"]','Well-ventilated 3BHK on the 12th floor with city views, two covered parking slots and a 5-minute walk to the BRTS corridor.','Hardik Patel','+91 98240 55671','hardik.patel@demo.com',NULL),
(8,'Bopal Family 2BHK for Rent','Rent','Apartment','Ahmedabad','Bopal','A-306, Shivalik Greens, Bopal',18000,20,2,2,900,120,'Active',1,0,1,'Ready to Move','["Lift","Security","Park","Power Backup"]','Semi-furnished 2BHK in a gated society near schools and the Bopal market. Family or working professionals preferred.','Nisha Desai','+91 98790 22814','nisha.desai@demo.com',NULL),
(9,'Satellite Road Corporate Office','Commercial','Commercial','Ahmedabad','Satellite','3rd Floor, Iscon Corporate Hub, Satellite Road',18500000,12333,0,2,1500,280,'Active',1,1,1,'Ready to Move','["Power Backup","Lift","Basement Parking","Conference Room"]','Plug-and-play office with 30 workstations, a cabin, pantry and reception, on a high-visibility main road.','Kunal Mehta','+91 98250 77310','kunal.mehta@demo.com',NULL),
(10,'Bandra West Sea-Facing 2BHK Rental','Rent','Apartment','Mumbai','Bandra West','Sea Breeze Apartments, Carter Road, Bandra West',145000,121,2,2,1200,190,'Active',1,1,1,'Ready to Move','["Sea View","Gym","Security","Power Backup"]','Fully furnished sea-facing 2BHK a short walk from Carter Road promenade. Prime location with 24x7 security.','Ayesha Qureshi','+91 98330 41290','ayesha.qureshi@demo.com',NULL),
(11,'Sarjapur Road Contemporary Villa','Buy','Villa','Bengaluru','Sarjapur Road','Villa 27, Palm Meadows, Sarjapur Road',38000000,9500,4,5,4000,140,'Active',0,0,1,'Ready to Move','["Private Garden","Clubhouse","Swimming Pool","Security","Solar Panels"]','Four-bedroom contemporary villa in a gated community with landscaped garden, home office and double-height living room.','Pranav Iyer','+91 98860 30415','pranav.iyer@demo.com',NULL),
(12,'Baner Hills 2BHK Apartment','Buy','Apartment','Pune','Baner','D-504, Baner Hills Residency, Baner',11500000,9583,2,2,1200,30,'Active',1,0,1,'Under Construction','["Gym","Swimming Pool","Clubhouse","Security"]','Modern 2BHK with hill views in a RERA-registered project, possession next year. Close to Baner-Pashan link road.','Sneha Kulkarni','+91 98220 66481','sneha.kulkarni@demo.com',NULL);

INSERT INTO projects (id,name,developer,city,locality,price_from,config,status,possession,hue,rera) VALUES
('pr1','Lodha Azure Towers','Lodha Group','Mumbai','Thane West',9800000,'1,2,3 BHK','Under Construction','Dec 2027',205,'P51700012345'),
('pr2','Prestige Lakeside Habitat','Prestige Estates','Bengaluru','Whitefield',14500000,'2,3,4 BHK','New Launch','Jun 2028',150,'PRM/KA/RERA/9988'),
('pr3','Godrej Green Vistas','Godrej Properties','Pune','Hinjewadi',7200000,'1,2,3 BHK','Under Construction','Mar 2027',95,'P52100027766'),
('pr4','DLF Privana','DLF Ltd','Gurugram','Sector 76',28000000,'3,4 BHK','New Launch','Dec 2028',25,'RC/REP/HARERA/GGM/771'),
('pr5','Sobha Dream Acres','Sobha Ltd','Hyderabad','Kokapet',11200000,'2,3 BHK','Ready to Move','Ready',265,'P02400003311'),
('pr6','Adani Shantigram','Adani Realty','Ahmedabad','SG Highway',8600000,'2,3,4 BHK','Under Construction','Sep 2027',190,'PR/GJ/AHMEDABAD/5521');

INSERT INTO saved_properties (user_id,property_id) VALUES (2,1),(2,4);

INSERT INTO appointments (code,property_id,user_id,name,mobile,visit_date,visit_time,visitors,status) VALUES
('PD-8821',1,2,'Aarav Mehta','9825011223','2026-12-05','11:00 AM',2,'Confirmed');
