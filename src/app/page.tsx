'use client'

import { useState } from 'react'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Activity, Lock, User, Pill } from 'lucide-react'
import DashboardLayout from '@/components/dashboard-layout'
import DashboardContent from '@/components/dashboard-content'

export default function LoginPage() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [isLoading, setIsLoading] = useState(false)
  const [isLoggedIn, setIsLoggedIn] = useState(false)
  const [userRole, setUserRole] = useState<'admin' | 'apoteker' | null>(null)

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault()
    setIsLoading(true)

    try {
      const response = await fetch('/api/auth/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ email, password }),
      })

      const data = await response.json()

      if (!response.ok) {
        throw new Error(data.error || 'Login gagal')
      }

      setIsLoggedIn(true)
      setUserRole(data.user.role)
    } catch (error) {
      console.error('Login error:', error)
      alert(error instanceof Error ? error.message : 'Login gagal')
    } finally {
      setIsLoading(false)
    }
  }

  const handleLogout = () => {
    setIsLoggedIn(false)
    setEmail('')
    setPassword('')
    setUserRole(null)
  }

  if (isLoggedIn) {
    return (
      <DashboardLayout>
        <DashboardContent />
      </DashboardLayout>
    )
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col items-center justify-center p-4">
      {/* Header Logo */}
      <div className="mb-8 text-center">
        <div className="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-sky-500 to-blue-600 rounded-2xl shadow-lg mb-4">
          <Pill className="w-10 h-10 text-white" />
        </div>
        <h1 className="text-3xl font-bold text-gray-800 mb-2">Sistem Apotik</h1>
        <p className="text-gray-600">Sistem Manajemen Apotik Terpadu</p>
      </div>

      {/* Login Card */}
      <Card className="w-full max-w-md bg-white/80 backdrop-blur-sm shadow-xl border-blue-100">
        <CardHeader className="space-y-1 text-center">
          <CardTitle className="text-2xl font-bold text-gray-800">
            Selamat Datang
          </CardTitle>
          <CardDescription className="text-gray-600">
            Masuk untuk mengelola sistem apotik
          </CardDescription>
        </CardHeader>

        <CardContent>
          <form onSubmit={handleLogin} className="space-y-6">
            <div className="space-y-2">
              <Label htmlFor="email" className="text-gray-700 flex items-center gap-2">
                <User className="w-4 h-4" />
                Email
              </Label>
              <Input
                id="email"
                type="email"
                placeholder="admin@apotik.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="border-blue-200 focus:border-sky-500 focus:ring-sky-500/20 h-11"
                required
              />
            </div>

            <div className="space-y-2">
              <Label htmlFor="password" className="text-gray-700 flex items-center gap-2">
                <Lock className="w-4 h-4" />
                Password
              </Label>
              <Input
                id="password"
                type="password"
                placeholder="••••••••"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="border-blue-200 focus:border-sky-500 focus:ring-sky-500/20 h-11"
                required
              />
            </div>

            <div className="flex items-center justify-between text-sm">
              <label className="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" className="w-4 h-4 rounded border-gray-300 text-sky-600 focus:ring-sky-500" />
                <span className="text-gray-600">Ingat saya</span>
              </label>
              <a href="#" className="text-sky-600 hover:text-sky-700 font-medium transition-colors">
                Lupa password?
              </a>
            </div>

            <Button
              type="submit"
              className="w-full h-11 bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white font-medium shadow-md hover:shadow-lg transition-all"
              disabled={isLoading}
            >
              {isLoading ? (
                <span className="flex items-center gap-2">
                  <Activity className="w-4 h-4 animate-spin" />
                  Memproses...
                </span>
              ) : (
                'Masuk'
              )}
            </Button>
          </form>
        </CardContent>

        <CardFooter className="flex flex-col space-y-4">
          <div className="relative w-full">
            <div className="absolute inset-0 flex items-center">
              <span className="w-full border-t border-blue-200" />
            </div>
            <div className="relative flex justify-center text-xs uppercase">
              <span className="bg-white px-2 text-gray-500">Atau masuk sebagai</span>
            </div>
          </div>

          <div className="grid grid-cols-2 gap-3 w-full">
            <Button
              variant="outline"
              type="button"
              className="border-blue-200 hover:bg-sky-50 hover:border-sky-300 text-gray-700"
              onClick={() => {
                setEmail('admin@apotik.com')
                setPassword('admin123')
              }}
            >
              <User className="w-4 h-4 mr-2 text-sky-600" />
              Admin
            </Button>
            <Button
              variant="outline"
              type="button"
              className="border-blue-200 hover:bg-sky-50 hover:border-sky-300 text-gray-700"
              onClick={() => {
                setEmail('apoteker@apotik.com')
                setPassword('apotek123')
              }}
            >
              <Pill className="w-4 h-4 mr-2 text-sky-600" />
              Apoteker
            </Button>
          </div>
        </CardFooter>
      </Card>

      {/* Footer */}
      <footer className="mt-8 text-center text-sm text-gray-600">
        <p>© 2025 Sistem Apotik. Dilindungi hak cipta.</p>
      </footer>
    </div>
  )
}
