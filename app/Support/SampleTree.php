<?php

namespace App\Support;

use App\Models\Tree;

/** Port of createSampleData() from the original single-file app. */
class SampleTree
{
    public static function populate(Tree $tree): void
    {
        // key => [name, gender, birth, death, location, occupation, notes]
        $rows = [
            'm1' => ['Henry Vance', 'male', '1918-03-12', '1994-11-02', 'Boston, MA', 'Shipbuilder', 'Founded the Vance marine workshop in 1946.'],
            'm2' => ['Margaret Hale', 'female', '1921-07-19', '2003-04-15', 'Boston, MA', 'Botanist', 'Published field guides on New England flora.'],
            'm3' => ['Arthur Vance', 'male', '1945-05-04', '2020-08-22', 'Seattle, WA', 'Structural Engineer', 'Designed several Pacific Northwest bridges.'],
            'm4' => ['Eleanor Brooks', 'female', '1947-10-30', null, 'Seattle, WA', 'Librarian', 'Avid archivist of family photographs.'],
            'm5' => ['Beatrice Vance', 'female', '1949-01-14', null, 'Portland, OR', 'Ceramicist', 'Runs a pottery studio in the Pearl District.'],
            'm6' => ['George Miller', 'male', '1948-06-21', null, 'Portland, OR', 'Jazz Pianist', null],
            'm7' => ['Daniel Vance', 'male', '1970-09-11', null, 'Seattle, WA', 'Architect', 'Focuses on sustainable timber architecture.'],
            'm8' => ['Clara Lin', 'female', '1972-02-28', null, 'Seattle, WA', 'Pediatrician', null],
            'm9' => ['Nora Vance', 'female', '1974-11-05', null, 'San Francisco, CA', 'Industrial Designer', null],
            'm10' => ['David Ross', 'male', '1973-04-17', null, 'Oakland, CA', 'Chef', null],
            'm11' => ['Samuel Miller', 'male', '1976-08-03', null, 'Denver, CO', 'Geologist', null],
            'm12' => ['Priya Patel', 'female', '1978-12-09', null, 'Denver, CO', 'Astrophysicist', null],
            'm13' => ['Maya Vance', 'female', '1996-04-22', null, 'Brooklyn, NY', 'Editorial Illustrator', null],
            'm14' => ['Liam Carter', 'male', '1995-10-12', null, 'Brooklyn, NY', 'Sound Designer', null],
            'm15' => ['Ethan Vance', 'male', '1999-07-08', null, 'Seattle, WA', 'Software Engineer', null],
            'm16' => ['Sofia Ross', 'female', '2001-03-15', null, 'Los Angeles, CA', 'Filmmaker', null],
            'm17' => ['Owen Miller', 'male', '2003-06-29', null, 'Boulder, CO', 'Student', null],
            'm18' => ['Leo Carter-Vance', 'male', '2023-05-19', null, 'Brooklyn, NY', null, 'Loves building blocks.'],
            'm19' => ['Zoe Carter-Vance', 'female', '2025-09-02', null, 'Brooklyn, NY', null, null],
        ];

        // [partners, status, marriage_date, children]
        $unions = [
            [['m1', 'm2'], 'married', '1943-06-12', ['m3', 'm5']],
            [['m3', 'm4'], 'married', '1968-08-24', ['m7', 'm9']],
            [['m5', 'm6'], 'married', '1974-05-18', ['m11']],
            [['m7', 'm8'], 'married', '1994-09-10', ['m13', 'm15']],
            [['m9', 'm10'], 'divorced', '1999-04-03', ['m16']],
            [['m11', 'm12'], 'partnered', '2001-11-11', ['m17']],
            [['m13', 'm14'], 'married', '2021-10-09', ['m18', 'm19']],
        ];

        $ids = [];
        foreach ($rows as $key => [$name, $gender, $birth, $death, $location, $occupation, $notes]) {
            $ids[$key] = $tree->members()->create([
                'name' => $name,
                'gender' => $gender,
                'birth_date' => $birth,
                'death_date' => $death,
                'is_living' => $death === null,
                'location' => $location,
                'occupation' => $occupation,
                'notes' => $notes,
            ])->id;
        }

        foreach ($unions as [$partners, $status, $date, $children]) {
            $union = $tree->unions()->create(['status' => $status, 'marriage_date' => $date]);
            foreach ($partners as $i => $key) {
                $union->partners()->attach($ids[$key], ['position' => $i]);
            }
            foreach ($children as $i => $key) {
                $union->children()->attach($ids[$key], ['position' => $i]);
            }
        }
    }
}
