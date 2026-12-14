<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['Lámpara Domo', 'Iluminación', 'Forma', 89, 15, 'Una lámpara de sobremesa con pantalla de cúpula y acabado mandarina. Su luz cálida acompaña la lectura al caer la tarde.'],
            ['Auriculares Onda', 'Audio', 'Aether', 119, 12, 'Auriculares inalámbricos en color marfil con almohadillas envolventes y diadema acolchada.'],
            ['Taza Cobalto', 'Mesa', 'Forma', 24, 28, 'Taza de gres esmaltado en azul cobalto. El relieve ondulado y el asa amplia hacen que cada pieza se sienta cómoda en la mano.'],
            ['Altavoz Nido', 'Audio', 'Aether', 79, 10, 'Altavoz compacto de sobremesa con caja de madera, frontal textil y rueda de volumen de aluminio.'],
            ['Botella Acero', 'Mesa', 'Kroma', 32, 20, 'Botella reutilizable de acero cepillado con tapón de rosca. Su perfil estrecho cabe en el bolsillo lateral de una mochila.'],
            ['Sujetalibros Arco', 'Escritorio', 'Kroma', 28, 16, 'Una pieza de acero plegado con remate redondeado y acabado terracota para mantener en pie los libros de tu escritorio.'],
        ];

        DB::transaction(function () use ($catalog): void {
            foreach ($catalog as $index => [$name, $categoryName, $brand, $price, $stock, $description]) {
                $category = Category::firstOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);
                $slug = Str::slug($name);

                Product::firstOrCreate(['slug' => $slug], [
                    'category_id' => $category->id,
                    'name' => $name,
                    'sku' => 'AS-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'brand' => $brand,
                    'price' => $price,
                    'stock' => $stock,
                    'description' => $description,
                    'image_url' => $slug.'.jpg',
                    'is_active' => true,
                    'is_featured' => $index < 3,
                ]);
            }
        });
    }
}
