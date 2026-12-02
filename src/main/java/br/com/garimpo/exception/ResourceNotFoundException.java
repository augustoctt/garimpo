package br.com.garimpo.exception;

public class ResourceNotFoundException extends RuntimeException {
    public ResourceNotFoundException(String resource, Long id) {
        super(resource + " com id " + id + " nao encontrado.");
    }
}
