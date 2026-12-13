package com.example.apotek_astria.network

import android.util.Base64
import java.security.SecureRandom
import javax.crypto.Cipher
import javax.crypto.SecretKey
import javax.crypto.spec.IvParameterSpec
import javax.crypto.spec.SecretKeySpec

object AesCrypto {

    private val panjangKey = setOf(16, 24, 32)
    private const val DEFAULT_SECRET_KEY = "ApotekAstria2026AesKey32Karakter"

    fun generateSecretKey(secret: String = DEFAULT_SECRET_KEY): SecretKey? {
        val bytes = secret.toByteArray(Charsets.UTF_8)
        if (bytes.size !in panjangKey) return null
        return SecretKeySpec(bytes, "AES")
    }

    fun generateInitVect(): IvParameterSpec {
        val iv = ByteArray(16)
        SecureRandom().nextBytes(iv)
        return IvParameterSpec(iv)
    }

    fun encrypt(plainText: String, secret: String = DEFAULT_SECRET_KEY): String {
        val secretKey = generateSecretKey(secret) ?: return ""
        return try {
            val ivSpec = generateInitVect()
            val cipher = Cipher.getInstance("AES/CBC/PKCS5PADDING")
            cipher.init(Cipher.ENCRYPT_MODE, secretKey, ivSpec)
            val encrypted = cipher.doFinal(plainText.toByteArray(Charsets.UTF_8))
            val ivB64 = Base64.encodeToString(ivSpec.iv, Base64.NO_WRAP)
            val cipherB64 = Base64.encodeToString(encrypted, Base64.NO_WRAP)
            "$ivB64:$cipherB64"
        } catch (_: Exception) {
            ""
        }
    }

    fun decrypt(encryptedText: String, secret: String = DEFAULT_SECRET_KEY): String? {
        val parts = encryptedText.split(":", limit = 2)
        if (parts.size != 2) return null
        val secretKey = generateSecretKey(secret) ?: return null
        return try {
            val ivBytes = Base64.decode(parts[0], Base64.DEFAULT)
            val cipherBytes = Base64.decode(parts[1], Base64.DEFAULT)
            if (ivBytes.size != 16) return null
            val cipher = Cipher.getInstance("AES/CBC/PKCS5PADDING")
            cipher.init(Cipher.DECRYPT_MODE, secretKey, IvParameterSpec(ivBytes))
            String(cipher.doFinal(cipherBytes), Charsets.UTF_8)
        } catch (_: Exception) {
            null
        }
    }
}