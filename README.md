# JejakWarisan

**A Web-Based Platform for the Digital Preservation of Cultural Heritage in Buleleng**

JejakWarisan is a web platform that documents and introduces the cultural heritage of Buleleng, Bali, through a digital story archive, an interactive map, and AI-based story recommendations.

## Course Information

| | |
|---|---|
| **Project** | Final Project (UAS) |
| **Course** | Object-Oriented Programming (SIFS124303) |
| **Lecturer** | Dr. Ir. Nyoman Tri Anindia Putra, S.Kom., M.Cs. |
| **Class** | IKI |
| **Study Program** | Information Systems |
| **Department** | Information Technology |
| **Faculty** | Engineering and Vocational Studies |
| **University** | Ganesha University of Education (Undiksha), 2026 |

## Group 4 Members

| No. | Name | NIM |
|---|---|---|
| 1 | Nazma Ramadhani | 2515091028 |
| 2 | Ni Made Ira Perlina | 2515091031 |
| 3 | Ni Luh Putu Terry Maharani Putri | 2515091034 |
| 4 | Putu Githa Kusuma Wardani | 2515091110 |

## Features

**Visitor**
- Browse the homepage and the cultural story archive
- Read detailed story information
- Explore story locations on the **Living Map**
- Get story suggestions from the **AI-based recommendation** feature

**Administrator**
- Log in to the admin dashboard
- Add, edit, and delete cultural stories
- Log out

## Technologies

- PHP (backend) and MySQL (database) with PDO
- HTML, CSS, JavaScript
- Leaflet and OpenStreetMap (Living Map)
- OpenAI API, model `gpt-4.1-mini` (recommendations)
- Laragon (local development environment)

## OOP Concepts Implemented

- **Encapsulation:** `Database` class with private properties
- **Abstraction:** abstract `User` class
- **Inheritance:** `Admin` extends `User`
- **Polymorphism:** method overriding in `Admin`
- **Design patterns:** Singleton (`Database`), Factory (`UserFactory`), Repository (`StoryRepository`)

## Installation

1. Install [Laragon](https://laragon.org/) and start Apache and MySQL.
2. Clone this repository into the Laragon `www` folder:
   ```
   cd C:\laragon\www
   git clone https://github.com/githaceo/JejakWarisan.git
   ```
3. Create a MySQL database named `jejak_warisan` and import the SQL file included in this repository.
4. Check the database settings in the project's configuration file so they match your local MySQL.
5. (Optional) Set your OpenAI API key to enable AI recommendations. Without a key, the app shows up to three stories from the archive instead.
6. Open `http://localhost/JejakWarisan` in your browser.

## Database

Database name: `jejak_warisan`

- `pengguna`: user and administrator accounts
- `cerita`: cultural story records, including location coordinates

## Links

- Source code: https://github.com/githaceo/JejakWarisan
