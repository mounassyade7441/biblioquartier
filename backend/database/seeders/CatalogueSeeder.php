<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catalogue de démonstration : 8 catégories et 51 livres réels avec leur couverture.
 *
 * On peut le relancer sans risque sur une base existante :
 *   php artisan db:seed --class=CatalogueSeeder
 * Les catégories et livres déjà présents sont mis à jour (pas de doublon),
 * les nouveaux sont ajoutés, et les prêts / adhérents ne sont pas touchés.
 */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        // Trouve (ou crée) chaque catégorie et les range dans un tableau ['Roman' => Category, ...]
        $categories = collect([
            'Roman', 'Policier', 'Science-fiction', 'Fantasy', 'BD', 'Jeunesse', 'Documentaire', 'Poésie',
        ])->mapWithKeys(fn (string $name) => [
            $name => Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]),
        ]);

        foreach ($this->books() as [$title, $author, $year, $category, $copies, $isbn, $summary]) {
            // Le livre est reconnu par son titre : mis à jour s'il existe, créé sinon.
            Book::withTrashed()->updateOrCreate(['title' => $title], [
                'author' => $author,
                'published_year' => $year,
                'category_id' => $categories[$category]->id,
                'total_copies' => $copies,
                'isbn' => $isbn,
                'cover_url' => self::coverUrl($title, $isbn),
                'summary' => $summary,
            ]);
        }
    }

    /**
     * Livres dont Google Books n'a pas de couverture française : on prend celle
     * d'Open Library (numéro d'image). Exemple : covers.openlibrary.org/b/id/11195264-M.jpg
     */
    private const OPEN_LIBRARY_COVERS = [
        'Ils étaient dix' => 11195264,
        'La Planète des singes' => 13313339,
        "Les Fiancés de l'hiver" => 8598143,
        'Une brève histoire du temps' => 10432365,
        'Alcools' => 4647361,
        'Une si longue lettre' => 14338907,
    ];

    /**
     * Adresse de la couverture : Google Books (d'après l'ISBN), sinon Open Library.
     * null = aucune vraie couverture trouvée : le site dessine alors une couverture
     * avec le titre (voir frontend/src/components/books/BookCover.jsx).
     */
    private static function coverUrl(string $title, ?string $isbn): ?string
    {
        if (isset(self::OPEN_LIBRARY_COVERS[$title])) {
            return 'https://covers.openlibrary.org/b/id/'.self::OPEN_LIBRARY_COVERS[$title].'-M.jpg';
        }

        return $isbn
            ? "https://books.google.com/books/content?vid=ISBN{$isbn}&printsec=frontcover&img=1&zoom=1"
            : null;
    }

    /** [titre, auteur, année, catégorie, nb d'exemplaires, ISBN de l'édition, résumé] */
    private function books(): array
    {
        return [
            ["L'Étranger", 'Albert Camus', 1942, 'Roman', 2, '9782070360024', "À Alger, Meursault, un employé de bureau indifférent à tout, tue un homme sur une plage écrasée de soleil. Son procès devient celui de son étrangeté au monde."],
            ['Les Misérables', 'Victor Hugo', 1862, 'Roman', 2, '2266083082', "Ancien forçat traqué par l'inspecteur Javert, Jean Valjean tente de se racheter et veille sur la jeune Cosette, jusqu'aux barricades parisiennes de 1832."],
            ['Madame Bovary', 'Gustave Flaubert', 1857, 'Roman', 1, '9782080706577', "Mariée à un médecin de campagne sans éclat, Emma Bovary rêve d'une vie romanesque et s'enfonce dans les illusions, les amants et les dettes."],
            ['Le Comte de Monte-Cristo', 'Alexandre Dumas', 1844, 'Roman', 2, '2253098051', "Trahi le jour de ses fiançailles et emprisonné au château d'If, Edmond Dantès s'évade, découvre un trésor et revient se venger sous une nouvelle identité."],
            ['Germinal', 'Émile Zola', 1885, 'Roman', 1, '2266082620', "Dans le Nord minier, Étienne Lantier découvre la misère des mineurs de Montsou et prend la tête d'une grève qui va tout bouleverser."],
            ["L'Élégance du hérisson", 'Muriel Barbery', 2006, 'Roman', 2, '2070780937', "Dans un immeuble bourgeois parisien, Renée, la concierge, cache sa grande culture, et Paloma, 12 ans, se cache du monde des adultes. Un nouveau voisin va les réunir."],
            ['Chanson douce', 'Leïla Slimani', 2016, 'Roman', 1, '2070196674', "Myriam et Paul engagent Louise, une nourrice parfaite, pour garder leurs enfants. Peu à peu, la dépendance mutuelle tourne au drame. Prix Goncourt 2016."],
            ['Ils étaient dix', 'Agatha Christie', 1939, 'Policier', 2, null, "Dix personnes que tout sépare sont invitées sur une île isolée. Une à une, elles meurent, au rythme des couplets d'une vieille comptine."],
            ['Le Chien des Baskerville', 'Arthur Conan Doyle', 1902, 'Policier', 1, '225300314X', "Une malédiction pèse sur la famille Baskerville : un chien monstrueux hanterait la lande. Sherlock Holmes et le docteur Watson mènent l'enquête."],
            ['Pars vite et reviens tard', 'Fred Vargas', 2001, 'Policier', 1, '2290349313', "À Paris, d'étranges 4 inversés apparaissent sur des portes, tandis que la peur de la peste se répand. Le commissaire Adamsberg enquête."],
            ["La Vérité sur l'affaire Harry Quebert", 'Joël Dicker', 2012, 'Policier', 2, '9782889730087', "Le jeune écrivain Marcus Goldman enquête pour innocenter son mentor, Harry Quebert, accusé du meurtre d'une adolescente disparue trente ans plus tôt."],
            ['Dune', 'Frank Herbert', 1965, 'Science-fiction', 1, '2221249488', "Sur Arrakis, planète désertique et unique source de l'Épice, le jeune Paul Atréides voit sa famille trahie et trouve refuge auprès du peuple Fremen."],
            ['1984', 'George Orwell', 1949, 'Science-fiction', 2, '9782072878497', "Dans un État totalitaire où Big Brother surveille chacun, Winston Smith, employé du ministère de la Vérité, ose douter et aimer."],
            ['Fahrenheit 451', 'Ray Bradbury', 1953, 'Science-fiction', 1, '2070415732', "Dans une société où les livres sont interdits, Montag est pompier : son métier est de les brûler. Jusqu'au jour où il commence à les lire."],
            ['La Planète des singes', 'Pierre Boulle', 1963, 'Science-fiction', 1, null, "Des voyageurs de l'espace atterrissent sur une planète où les singes sont civilisés et les humains réduits à l'état d'animaux."],
            ['Le Hobbit', 'J. R. R. Tolkien', 1937, 'Fantasy', 2, '2010199073', "Bilbo Sacquet, un hobbit casanier, est entraîné par le magicien Gandalf et treize nains dans une quête pour reprendre un trésor gardé par le dragon Smaug."],
            ["Les Fiancés de l'hiver", 'Christelle Dabos', 2013, 'Fantasy', 1, null, "Ophélie, qui sait traverser les miroirs et lire le passé des objets, est fiancée de force à Thorn et doit quitter son arche pour la mystérieuse Citacielle."],
            ['Astérix le Gaulois', 'René Goscinny et Albert Uderzo', 1961, 'BD', 2, '2205000969', "En 50 avant J.-C., un petit village d'irréductibles Gaulois résiste encore et toujours à l'envahisseur romain grâce à une potion magique."],
            ['Le Lotus bleu', 'Hergé', 1936, 'BD', 1, null, "Tintin part en Chine sur la piste d'un trafic d'opium et se lie d'amitié avec le jeune Tchang, dans un Shanghai sous tension."],
            ['Persepolis', 'Marjane Satrapi', 2000, 'BD', 1, '9782844146762', "Marjane Satrapi raconte son enfance à Téhéran pendant la révolution islamique et la guerre Iran-Irak, avec humour et en noir et blanc."],
            ["L'Arabe du futur", 'Riad Sattouf', 2014, 'BD', 1, null, "Riad Sattouf raconte son enfance entre la Libye de Kadhafi, la France et la Syrie d'Hafez el-Assad, à travers le regard d'un petit garçon."],
            ['Blacksad : Quelque part entre les ombres', 'Juan Díaz Canales et Juanjo Guarnido', 2000, 'BD', 1, '9782205078046', "Dans une Amérique des années 50 peuplée d'animaux, le détective privé John Blacksad enquête sur le meurtre d'une actrice qu'il a aimée."],
            ['Le Petit Prince', 'Antoine de Saint-Exupéry', 1943, 'Jeunesse', 3, '9782070515783', "Un aviateur en panne dans le désert rencontre un petit prince venu d'une autre planète, qui lui raconte son voyage et sa rose."],
            ["Harry Potter à l'école des sorciers", 'J. K. Rowling', 1997, 'Jeunesse', 3, '9782070584628', "Le jour de ses onze ans, Harry apprend qu'il est un sorcier et entre à Poudlard, où l'attendent amitiés, mystères et un terrible ennemi."],
            ['Le Petit Nicolas', 'René Goscinny et Jean-Jacques Sempé', 1959, 'Jeunesse', 2, '2070612767', "Les aventures drôles et tendres de Nicolas et de ses copains, à l'école, à la maison et dans le terrain vague."],
            ['Matilda', 'Roald Dahl', 1988, 'Jeunesse', 1, '9782070576968', "Matilda, petite fille surdouée et passionnée de lecture, tient tête à ses parents odieux et à la terrible directrice, Mlle Legourdin."],
            ["Sapiens : Une brève histoire de l'humanité", 'Yuval Noah Harari', 2015, 'Documentaire', 2, '9782226257017', "Comment Homo sapiens, un animal sans importance, est-il devenu le maître de la planète ? Un panorama de 70 000 ans d'histoire humaine."],
            ['Une brève histoire du temps', 'Stephen Hawking', 1988, 'Documentaire', 1, null, "Du Big Bang aux trous noirs, Stephen Hawking explique les grandes questions de la cosmologie à la portée de tous."],
            ['Les Fleurs du mal', 'Charles Baudelaire', 1857, 'Poésie', 1, '9782322143740', "Le recueil majeur de Baudelaire, entre spleen et idéal, qui cherche la beauté jusque dans la laideur et la mélancolie de la ville moderne."],
            ['Alcools', 'Guillaume Apollinaire', 1913, 'Poésie', 1, null, "Un recueil sans ponctuation qui mêle tradition et modernité, de « Zone » au « Pont Mirabeau »."],

            // --- Ajouts du 26/11/2026 ---
            ['La Peste', 'Albert Camus', 1947, 'Roman', 2, '9782070349579', "À Oran, une épidémie de peste enferme la ville. Le docteur Rieux et quelques hommes de bonne volonté luttent contre le fléau, chacun à sa manière."],
            ['Bel-Ami', 'Guy de Maupassant', 1885, 'Roman', 1, '207040935X', "Georges Duroy, ancien soldat sans le sou mais séduisant, gravit les échelons du journalisme parisien en se servant des femmes qu'il rencontre."],
            ['Le Rouge et le Noir', 'Stendhal', 1830, 'Roman', 1, '9782266082709', "Fils de charpentier ambitieux, Julien Sorel devient précepteur chez M. de Rênal, puis secrétaire d'un marquis à Paris, prêt à tout pour s'élever."],
            ["L'Alchimiste", 'Paulo Coelho', 1988, 'Roman', 2, '2290004448', "Santiago, un jeune berger andalou, quitte tout pour suivre un rêve : trouver un trésor caché au pied des pyramides d'Égypte."],
            ['Une si longue lettre', 'Mariama Bâ', 1979, 'Roman', 2, null, "À la mort de son mari, Ramatoulaye écrit à son amie Aïssatou. Une longue lettre sur la condition des femmes, la polygamie et l'amitié dans le Sénégal des années 70."],
            ["L'Aventure ambiguë", 'Cheikh Hamidou Kane', 1961, 'Roman', 1, null, "Samba Diallo, enfant de la noblesse peule formé à l'école coranique, part étudier à l'école française puis à Paris, déchiré entre deux cultures."],
            ['Les Bouts de bois de Dieu', 'Ousmane Sembène', 1960, 'Roman', 1, null, "En 1947, les cheminots de la ligne Dakar-Niger se mettent en grève. Femmes et hommes tiennent bon face à la compagnie coloniale."],
            ["Le Crime de l'Orient-Express", 'Agatha Christie', 1934, 'Policier', 2, '9782253010210', "Bloqué par la neige en pleine Yougoslavie, l'Orient-Express devient le théâtre d'un meurtre. Hercule Poirot interroge des passagers qui ont tous un alibi."],
            ['La Fille du train', 'Paula Hawkins', 2015, 'Policier', 1, null, "Chaque jour, Rachel observe depuis son train un couple qu'elle croit parfait. Quand la jeune femme disparaît, Rachel se retrouve mêlée à l'enquête."],
            ["Millénium 1 : Les hommes qui n'aimaient pas les femmes", 'Stieg Larsson', 2005, 'Policier', 1, '9782742793099', "Le journaliste Mikael Blomkvist et la hackeuse Lisbeth Salander enquêtent sur la disparition d'une jeune fille d'une riche famille suédoise, quarante ans plus tôt."],
            ['Le Meilleur des mondes', 'Aldous Huxley', 1932, 'Science-fiction', 1, '9782266128568', "Dans une société où les humains sont fabriqués en laboratoire et conditionnés pour être heureux, Bernard Marx et un « Sauvage » remettent tout en question."],
            ['Fondation', 'Isaac Asimov', 1951, 'Science-fiction', 1, '9782070360536', "Le mathématicien Hari Seldon prédit la chute de l'Empire galactique et crée la Fondation pour abréger les siècles de barbarie qui suivront."],
            ["Le Seigneur des anneaux : La Communauté de l'anneau", 'J. R. R. Tolkien', 1954, 'Fantasy', 2, '2266154117', "Frodon hérite d'un anneau maléfique convoité par Sauron. Avec huit compagnons, il part pour le détruire dans les flammes de la Montagne du Destin."],
            ['Le Trône de fer', 'George R. R. Martin', 1996, 'Fantasy', 1, '9782290019436', "Sur le continent de Westeros, les grandes familles se disputent le Trône de fer, tandis qu'au nord, au-delà du Mur, une menace ancienne se réveille."],
            ['On a marché sur la Lune', 'Hergé', 1954, 'BD', 2, '220300116X', "Tintin, le capitaine Haddock, Milou et le professeur Tournesol embarquent dans la fusée lunaire, quinze ans avant Neil Armstrong."],
            ['Aya de Yopougon', 'Marguerite Abouet et Clément Oubrerie', 2005, 'BD', 1, '2070455084', "À Abidjan, à la fin des années 70, Aya, 19 ans, rêve de devenir médecin, tandis que ses amies préfèrent les sorties et les garçons du quartier."],
            ['Charlie et la chocolaterie', 'Roald Dahl', 1964, 'Jeunesse', 2, '9782070601578', "Charlie, un garçon pauvre, trouve l'un des cinq tickets d'or qui permettent de visiter la mystérieuse chocolaterie de M. Willy Wonka."],
            ['Hunger Games', 'Suzanne Collins', 2008, 'Jeunesse', 2, '2266260774', "Dans le pays de Panem, Katniss, 16 ans, se porte volontaire à la place de sa sœur pour participer aux Hunger Games, un jeu télévisé où il faut tuer pour survivre."],
            ["Le Journal d'Anne Frank", 'Anne Frank', 1947, 'Documentaire', 2, '9782253073093', "Cachée avec sa famille à Amsterdam pendant l'occupation nazie, Anne, 13 ans, raconte dans son journal deux années de vie clandestine."],
            ['Paroles', 'Jacques Prévert', 1946, 'Poésie', 1, '2070367622', "Le recueil le plus célèbre de Prévert : des poèmes simples et pleins d'humour et de tendresse, comme « Barbara » ou « Déjeuner du matin »."],
            ['Les Contemplations', 'Victor Hugo', 1856, 'Poésie', 1, '9782070437283', "Un recueil marqué par la mort de sa fille Léopoldine, du bonheur d'« Autrefois » au deuil d'« Aujourd'hui », avec le célèbre « Demain, dès l'aube… »."],
        ];
    }
}
