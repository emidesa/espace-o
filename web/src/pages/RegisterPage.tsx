import { useState } from 'react'
import type { FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import logo from '../assets/logo.svg'
import './RegisterPage.css'

/** Données envoyées à POST /api/users */
type RegisterData = {
  pseudo: string
  email: string
  plainPassword: string
  comfortLevel: number | null
  ageConfirmed: boolean
  cguAccepted: boolean
}

/** Erreurs de validation, rangées par nom de champ */
type FieldErrors = Record<string, string>

/** Les trois niveaux de confort, textes de la maquette */
const LEVELS = [
  { value: 1, title: 'Confort standard avec vigilance', description: "Le mobilier standard me convient, mais je peux parfois me sentir à l'étroit." },
  { value: 2, title: 'Sensibilité aux contraintes', description: 'Les espaces étroits, les accoudoirs fixes ou les passages serrés peuvent être inconfortables.' },
  { value: 3, title: 'Besoin de confort renforcé', description: "J'ai besoin d'espaces larges pour circuler et d'assises stables et confortables." },
]

/** Envoie l'inscription à l'API. En cas d'erreur 422, renvoie les messages par champ. */
async function registerUser(data: RegisterData): Promise<void> {
  const response = await fetch(`${import.meta.env.VITE_API_URL}/api/users`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/ld+json' },
    body: JSON.stringify(data),
  })

  if (response.status === 422) {
    const body = await response.json()
    const errors: FieldErrors = {}
    for (const violation of body.violations) {
      errors[violation.propertyPath] = violation.message
    }
    throw errors
  }

  if (!response.ok) {
    throw { form: 'Une erreur est survenue, réessaie plus tard.' }
  }
}

function RegisterPage() {
  const [form, setForm] = useState<RegisterData>({
    pseudo: '',
    email: '',
    plainPassword: '',
    comfortLevel: null,
    ageConfirmed: false,
    cguAccepted: false,
  })
  const [showPassword, setShowPassword] = useState(false)

  const mutation = useMutation<void, FieldErrors, RegisterData>({ mutationFn: registerUser })
  const errors = mutation.error ?? {}

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    mutation.mutate(form)
  }

  if (mutation.isSuccess) {
    return (
      <main className="register">
        <div className="register-card">
          <h1>Compte créé !</h1>
          <p>Vérifie ta boîte mail pour activer ton compte.</p>
        </div>
      </main>
    )
  }

  return (
    <main className="register">
      <header className="register-header">
        <img src={logo} alt="" width="66" height="66" />
        <p className="register-brand">Espaces O+</p>
        <p className="register-tagline">Offrir à chaque corps l'espace qu'il mérite</p>
      </header>

      <form className="register-card" onSubmit={handleSubmit} noValidate>
        <h1>Créer un compte</h1>
        <p className="register-subtitle">Rejoins la communauté Espaces O+</p>

        <div className="field">
          <label htmlFor="pseudo">Pseudonyme</label>
          <input
            id="pseudo"
            value={form.pseudo}
            onChange={(e) => setForm({ ...form, pseudo: e.target.value })}
            autoComplete="username"
          />
          {errors.pseudo && <p className="field-error">{errors.pseudo}</p>}
        </div>

        <div className="field">
          <label htmlFor="email">Adresse e-mail</label>
          <input
            id="email"
            type="email"
            value={form.email}
            onChange={(e) => setForm({ ...form, email: e.target.value })}
            autoComplete="email"
          />
          {errors.email && <p className="field-error">{errors.email}</p>}
        </div>

        <div className="field">
          <label htmlFor="password">Mot de passe (12 caractères minimum)</label>
          <div className="password">
            <input
              id="password"
              type={showPassword ? 'text' : 'password'}
              value={form.plainPassword}
              onChange={(e) => setForm({ ...form, plainPassword: e.target.value })}
              autoComplete="new-password"
            />
            <button type="button" onClick={() => setShowPassword(!showPassword)}>
              {showPassword ? 'Masquer' : 'Afficher'}
            </button>
          </div>
          {errors.plainPassword && <p className="field-error">{errors.plainPassword}</p>}
        </div>

        <fieldset className="levels">
          <legend>Mon niveau de confort</legend>
          <p className="register-subtitle">Aide-nous à te proposer les lieux adaptés</p>
          {LEVELS.map((level) => (
            <label key={level.value} className={form.comfortLevel === level.value ? 'level level-selected' : 'level'}>
              <input
                type="radio"
                name="comfortLevel"
                checked={form.comfortLevel === level.value}
                onChange={() => setForm({ ...form, comfortLevel: level.value })}
              />
              <span className="level-number">{level.value}</span>
              <span>
                <span className="level-title">{level.title}</span>
                <span className="level-description">{level.description}</span>
              </span>
            </label>
          ))}
          {errors.comfortLevel && <p className="field-error">{errors.comfortLevel}</p>}
        </fieldset>

        <div className="checkbox">
          <input
            id="age"
            type="checkbox"
            checked={form.ageConfirmed}
            onChange={(e) => setForm({ ...form, ageConfirmed: e.target.checked })}
          />
          <label htmlFor="age">J'atteste avoir au moins 15 ans</label>
        </div>
        {errors.ageConfirmed && <p className="field-error">{errors.ageConfirmed}</p>}

        <div className="checkbox">
          <input
            id="cgu"
            type="checkbox"
            checked={form.cguAccepted}
            onChange={(e) => setForm({ ...form, cguAccepted: e.target.checked })}
          />
          <label htmlFor="cgu">
            J'accepte les <strong>conditions d'utilisation</strong> et la politique de confidentialité
          </label>
        </div>
        {errors.cguAccepted && <p className="field-error">{errors.cguAccepted}</p>}

        {errors.form && <p className="field-error">{errors.form}</p>}

        <button type="submit" className="button-primary" disabled={mutation.isPending}>
          {mutation.isPending ? 'Création…' : 'Créer mon compte'}
        </button>
      </form>
    </main>
  )
}

export default RegisterPage
