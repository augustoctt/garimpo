package br.com.garimpo.service;

import java.text.Normalizer;
import java.util.Map;
import java.util.Set;

final class CatalogoProdutos {

    private static final Map<String, String> CATEGORIAS = Map.ofEntries(
            Map.entry("roupas", "100"),
            Map.entry("calcados", "200"),
            Map.entry("bolsas", "300"),
            Map.entry("acessorios", "400"),
            Map.entry("casa e decoracao", "500"),
            Map.entry("livros e papelaria", "600"),
            Map.entry("eletronicos", "700"),
            Map.entry("esportes e lazer", "800"),
            Map.entry("infantil", "900")
    );

    private static final Set<String> SUBCATEGORIAS = Set.of(
            "101", "102", "103", "104", "105",
            "201", "202", "203", "204", "205",
            "301", "302", "303", "304",
            "401", "402", "403", "404", "405",
            "501", "502", "503", "504", "505",
            "601", "602", "603", "604",
            "701", "702", "703", "704",
            "801", "802", "803", "804",
            "901", "902", "903", "904"
    );

    private CatalogoProdutos() {
    }

    static String prefixo(String categoria, String subcategoria) {
        String codigoCategoria = CATEGORIAS.get(normalizar(categoria));
        if (codigoCategoria == null) {
            return "999";
        }
        String subcategoriaNormalizada = normalizar(subcategoria);
        if (SUBCATEGORIAS.contains(subcategoriaNormalizada)
                && subcategoriaNormalizada.startsWith(codigoCategoria.substring(0, 1))) {
            return subcategoriaNormalizada;
        }
        return codigoCategoria + "0";
    }

    private static String normalizar(String value) {
        return Normalizer.normalize(value, Normalizer.Form.NFD)
                .replaceAll("\\p{M}", "")
                .trim()
                .toLowerCase();
    }
}
